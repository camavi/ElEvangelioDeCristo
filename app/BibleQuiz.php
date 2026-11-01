<?php

namespace App;

use App\Models\BibleQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BibleQuiz
{
    public const LENGTHS = [5, 10, 20, 40];

    public const LEVELS = ['easy' => 'Primeros pasos', 'medium' => 'En el camino', 'hard' => 'Raíces profundas', 'ultra' => 'Gran desafío'];

    public function questions(string $difficulty): Collection
    {
        return BibleQuestion::query()->where('difficulty', $difficulty)
            ->where(function ($query): void {
                $query->where('is_active', true)->where('review_status', 'approved');
                if (app()->environment('local')) {
                    $query->orWhere('review_status', 'pending');
                }
            })->with(['translations' => fn ($query) => $query->where('lang', 'es'), 'options'])
            ->whereHas('translations', fn ($query) => $query->where('lang', 'es'))
            ->get()->unique(fn (BibleQuestion $question): string => $this->normalize($question->translations->first()->prompt))->values();
    }

    public function availability(): array
    {
        return collect(self::LEVELS)->map(fn (string $label, string $level): int => $this->questions($level)->count())->all();
    }

    public function create(string $difficulty, int $length): array
    {
        $questions = $this->questions($difficulty)->shuffle()->take($length);
        if ($questions->count() < $length) {
            throw ValidationException::withMessages(['length' => 'Todavía no hay suficientes preguntas diferentes para esta selección.']);
        }

        return ['ids' => $questions->pluck('id')->all(), 'difficulty' => $difficulty, 'cursor' => 0, 'answers' => [], 'expires' => now()->addHours(2)->timestamp,
            'option_orders' => $questions->mapWithKeys(fn (BibleQuestion $question): array => [$question->id => $question->options->pluck('option_key')->shuffle()->all()])->all()];
    }

    public function state(array $run): array
    {
        $total = count($run['ids']);
        $score = count(array_filter($run['answers'], fn (array $answer): bool => $answer['correct']));
        if ($run['cursor'] >= $total) {
            return ['finished' => true, 'total' => $total, 'score' => $score, 'difficulty' => $run['difficulty'], 'review' => array_values($run['answers'])];
        }
        $question = BibleQuestion::with(['translations', 'options'])->findOrFail($run['ids'][$run['cursor']]);
        $translation = $question->translations->firstWhere('lang', 'es');
        $options = collect($run['option_orders'][$question->id])->map(function (string $key) use ($question): array {
            $option = $question->options->firstWhere('option_key', $key);

            return ['key' => $key, 'text' => $option->translations['es']];
        })->all();

        return ['finished' => false, 'total' => $total, 'index' => $run['cursor'] + 1, 'score' => $score, 'difficulty' => $run['difficulty'],
            'question' => ['id' => $question->id, 'type' => $question->qtype, 'prompt' => $translation->prompt, 'hint' => $translation->hint, 'options' => $options],
            'feedback' => $run['answers'][$question->id] ?? null];
    }

    public function answer(array $run, int $questionId, string $answer): array
    {
        if (($run['ids'][$run['cursor']] ?? null) !== $questionId) {
            throw ValidationException::withMessages(['answer' => 'Esta pregunta ya no es la actual. Recarga la partida.']);
        }
        if (isset($run['answers'][$questionId])) {
            return $run;
        }
        $question = BibleQuestion::with(['translations', 'options'])->findOrFail($questionId);
        $translation = $question->translations->firstWhere('lang', 'es');
        $answer = trim($answer);
        if ($question->qtype === 'free') {
            $accepted = array_column($question->accepted_answers, 'answer');
            if ($translation->answer_text) {
                $accepted[] = $translation->answer_text;
            }
            $correct = in_array($this->normalize($answer), array_map($this->normalize(...), $accepted), true);
            $correctText = $translation->answer_text ?: $accepted[0];
        } elseif ($question->qtype === 'true_false') {
            if (! in_array($answer, ['true', 'false'], true)) {
                throw ValidationException::withMessages(['answer' => 'Selecciona verdadero o falso.']);
            }
            $correct = ($answer === 'true') === $question->is_true;
            $correctText = $question->is_true ? 'Verdadero' : 'Falso';
        } else {
            $selected = $question->options->firstWhere('option_key', $answer);
            if ($selected === null) {
                throw ValidationException::withMessages(['answer' => 'Selecciona una de las opciones.']);
            }
            $correct = $selected->is_correct;
            $correctText = $question->options->firstWhere('is_correct', true)->translations['es'];
            $answer = $selected->translations['es'];
        }
        $run['answers'][$questionId] = ['correct' => $correct, 'prompt' => $translation->prompt, 'given' => $question->qtype === 'true_false' ? ($answer === 'true' ? 'Verdadero' : 'Falso') : $answer, 'answer' => $correctText, 'message' => $translation->message, 'verses' => $question->verses];

        return $run;
    }

    public function next(array $run, int $questionId): array
    {
        $id = $run['ids'][$run['cursor']] ?? null;
        if ($id !== $questionId && isset($run['answers'][$questionId])) {
            return $run;
        }
        if ($id === null || $id !== $questionId || ! isset($run['answers'][$id])) {
            throw ValidationException::withMessages(['answer' => 'Responde antes de continuar.']);
        }
        $run['cursor']++;

        return $run;
    }

    public function normalize(string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($text))));
    }
}
