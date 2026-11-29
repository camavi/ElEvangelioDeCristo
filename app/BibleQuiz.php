<?php

namespace App;

use App\Models\BibleQuestion;
use App\Models\BibleQuestionOption;
use App\Models\BibleQuestionTranslation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BibleQuiz
{
    public const LENGTHS = [5, 10, 20, 40];

    public const QUESTION_TYPES = [
        'mcq' => 'Opción múltiple', 'true_false' => 'Verdadero o falso',
        'multi_select' => 'Selección múltiple', 'matching' => 'Relacionar', 'ordering' => 'Ordenar acontecimientos',
        'who-am-i' => '¿Quién soy?', 'who-said-it' => '¿Quién lo dijo?', 'complete-verse' => 'Completar el versículo',
        'odd-one-out' => 'Encuentra el intruso', 'where-event' => '¿Dónde ocurrió?', 'lectura-atenta' => 'Lectura atenta',
    ];

    public function questionType(BibleQuestion $question): string
    {
        foreach (['who-am-i', 'who-said-it', 'complete-verse', 'odd-one-out', 'where-event', 'lectura-atenta'] as $type) {
            if (in_array($type, $question->tags ?? [], true)) {
                return $type;
            }
        }

        return $question->qtype;
    }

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

    public function create(string $difficulty, int $length, array $seen = [], ?array $types = null): array
    {
        $pool = $this->questions($difficulty);
        if ($types !== null) {
            $pool = $pool->filter(fn (BibleQuestion $question): bool => in_array($this->questionType($question), $types, true));
        }
        $learning = app(QuizLearning::class);
        $exposure = fn (BibleQuestion $question): int => $seen[$learning->fingerprint($question->translations->first()->prompt)] ?? 0;
        $reserved = collect();
        $formats = collect(['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select', 'true_false'])->shuffle()->all();
        if (in_array($difficulty, ['hard', 'ultra'], true)) {
            array_unshift($formats, 'lectura-atenta');
        }
        foreach ($formats as $format) {
            $question = $pool->filter(fn (BibleQuestion $question): bool => $format === 'true_false' ? $question->qtype === 'true_false' : in_array($format, $question->tags ?? [], true))->shuffle()->sortBy($exposure)->first();
            if ($question !== null) {
                $reserved->push($question);
            }
        }
        $reserved = $reserved->unique('id')->take($length);
        $questions = $pool->whereNotIn('id', $reserved->pluck('id'))->shuffle()->sortBy($exposure)->take($length - $reserved->count())->merge($reserved)->shuffle();
        if ($questions->count() < $length) {
            throw ValidationException::withMessages(['length' => 'Todavía no hay suficientes preguntas diferentes para esta selección.']);
        }

        return ['snapshot' => $questions->keyBy('id')->toArray(), 'ids' => $questions->pluck('id')->all(), 'difficulty' => $difficulty, 'cursor' => 0, 'answers' => [], 'expires' => now()->addHours(2)->timestamp,
            'option_orders' => $questions->mapWithKeys(fn (BibleQuestion $question): array => [$question->id => $question->options->pluck('option_key')->shuffle()->all()])->all()];
    }

    public function challengeRun(array $snapshot, string $difficulty): array
    {
        return ['snapshot' => $snapshot, 'ids' => collect(array_keys($snapshot))->map(fn ($id): int => (int) $id)->shuffle()->all(), 'difficulty' => $difficulty, 'cursor' => 0, 'answers' => [], 'expires' => now()->addHours(2)->timestamp,
            'option_orders' => collect($snapshot)->map(fn (array $question): array => collect($question['options'])->pluck('option_key')->shuffle()->all())->all()];
    }

    private function question(array $run, int $id): BibleQuestion
    {
        if (! isset($run['snapshot'][$id])) {
            return BibleQuestion::with(['translations', 'options'])->findOrFail($id);
        }
        $data = $run['snapshot'][$id];
        $question = (new BibleQuestion)->forceFill(collect($data)->except(['translations', 'options'])->all());
        $question->setRelation('translations', (new BibleQuestionTranslation)->newCollection(array_map(fn (array $row): BibleQuestionTranslation => (new BibleQuestionTranslation)->forceFill($row), $data['translations'])));
        $question->setRelation('options', (new BibleQuestionOption)->newCollection(array_map(fn (array $row): BibleQuestionOption => (new BibleQuestionOption)->forceFill($row), $data['options'])));

        return $question;
    }

    public function state(array $run): array
    {
        $total = count($run['ids']);
        $score = count(array_filter($run['answers'], fn (array $answer): bool => $answer['correct']));
        if ($run['cursor'] >= $total) {
            return ['finished' => true, 'total' => $total, 'score' => $score, 'difficulty' => $run['difficulty'], 'review' => array_values($run['answers'])];
        }
        $question = $this->question($run, $run['ids'][$run['cursor']]);
        $translation = $question->translations->firstWhere('lang', 'es');
        $order = $run['option_orders'][$question->id];
        if ($question->qtype === 'ordering' && $order === json_decode($question->accepted_answers[0]['answer'], true)) {
            $order = array_merge(array_slice($order, 1), [$order[0]]);
        }
        $options = collect($order)->map(function (string $key) use ($question): array {
            $option = $question->options->firstWhere('option_key', $key);

            return ['key' => $key, 'text' => $option->translations['es']];
        })->all();

        $spokenOptions = $question->qtype === 'true_false' ? ['true' => 'Verdadero', 'false' => 'Falso'] : array_column($options, 'text', 'key');
        $audio = QuizAudio::clips((string) $question->ref, ['prompt' => $translation->prompt] + $spokenOptions);

        return ['finished' => false, 'total' => $total, 'index' => $run['cursor'] + 1, 'score' => $score, 'difficulty' => $run['difficulty'],
            'question' => ['id' => $question->id, 'type' => $question->qtype, 'prompt' => $translation->prompt, 'audio' => $audio, 'hint' => $translation->hint, 'options' => $options,
                'matching' => $question->qtype === 'matching' ? [
                    'left' => array_values(array_filter($options, fn (array $option): bool => str_starts_with($option['key'], 'l'))),
                    'right' => array_values(array_filter($options, fn (array $option): bool => str_starts_with($option['key'], 'r'))),
                ] : null,
                'format' => match (true) {
                    in_array('who-am-i', $question->tags ?? [], true) => 'who_am_i',
                    in_array('who-said-it', $question->tags ?? [], true) => 'who_said_it',
                    in_array('complete-verse', $question->tags ?? [], true) => 'complete_verse',
                    in_array('odd-one-out', $question->tags ?? [], true) => 'odd_one_out',
                    in_array('where-event', $question->tags ?? [], true) => 'where_event',
                    default => $question->qtype,
                },
                'clues' => in_array('who-am-i', $question->tags ?? [], true) ? array_values(array_filter(explode("\n", (string) $translation->hint))) : []],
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
        $question = $this->question($run, $questionId);
        $translation = $question->translations->firstWhere('lang', 'es');
        $answer = trim($answer);
        if ($question->qtype === 'multi_select') {
            $selectedKeys = json_decode($answer, true);
            $keys = $question->options->pluck('option_key')->all();
            if (! is_array($selectedKeys) || ! array_is_list($selectedKeys) || $selectedKeys === [] || count(array_filter($selectedKeys, is_string(...))) !== count($selectedKeys) || count(array_unique($selectedKeys)) !== count($selectedKeys) || array_diff($selectedKeys, $keys) !== []) {
                throw ValidationException::withMessages(['answer' => 'Selecciona al menos una opción válida, sin repetir opciones.']);
            }
            $expected = $question->options->where('is_correct', true)->pluck('option_key')->all();
            sort($selectedKeys);
            sort($expected);
            $correct = $selectedKeys === $expected;
            $labels = $question->options->mapWithKeys(fn (BibleQuestionOption $option): array => [$option->option_key => $option->translations['es']])->all();
            $correctText = implode(' · ', array_map(fn (string $key): string => $labels[$key], $expected));
            $answer = implode(' · ', array_map(fn (string $key): string => $labels[$key], $selectedKeys));
        } elseif ($question->qtype === 'matching') {
            $pairs = json_decode($answer, true);
            $keys = $question->options->pluck('option_key')->all();
            $left = array_filter($keys, fn (string $key): bool => str_starts_with($key, 'l'));
            $right = array_filter($keys, fn (string $key): bool => str_starts_with($key, 'r'));
            if (! is_array($pairs) || array_is_list($pairs) || count($pairs) !== count($left) || count(array_filter($pairs, is_string(...))) !== count($left) || count(array_unique($pairs)) !== count($right) || array_diff($left, array_keys($pairs)) !== [] || array_diff($right, array_values($pairs)) !== []) {
                throw ValidationException::withMessages(['answer' => 'Relaciona cada elemento con una alternativa diferente.']);
            }
            $expected = json_decode($question->accepted_answers[0]['answer'], true, flags: JSON_THROW_ON_ERROR);
            ksort($pairs);
            ksort($expected);
            $correct = $pairs === $expected;
            $labels = $question->options->mapWithKeys(fn (BibleQuestionOption $option): array => [$option->option_key => $option->translations['es']])->all();
            $describe = fn (array $map): string => implode(' · ', collect($map)->map(fn (string $value, string $key): string => $labels[$key].' ↔ '.$labels[$value])->all());
            $correctText = $describe($expected);
            $answer = $describe($pairs);
        } elseif ($question->qtype === 'ordering') {
            $sequence = json_decode($answer, true);
            $keys = $question->options->pluck('option_key')->all();
            if (! is_array($sequence) || ! array_is_list($sequence) || count($sequence) !== count($keys) || count(array_filter($sequence, is_string(...))) !== count($keys) || count(array_unique($sequence)) !== count($keys) || array_diff($keys, $sequence) !== []) {
                throw ValidationException::withMessages(['answer' => 'Ordena todos los acontecimientos una sola vez.']);
            }
            $expected = json_decode($question->accepted_answers[0]['answer'], true, flags: JSON_THROW_ON_ERROR);
            $correct = $sequence === $expected;
            $labels = $question->options->mapWithKeys(fn (BibleQuestionOption $option): array => [$option->option_key => $option->translations['es']])->all();
            $correctText = implode(' → ', array_map(fn (string $key): string => $labels[$key], $expected));
            $answer = implode(' → ', array_map(fn (string $key): string => $labels[$key], $sequence));
        } elseif ($question->qtype === 'free') {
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

        if ($question->qtype === 'multi_select') {
            $run['answers'][$questionId]['given_keys'] = $selectedKeys;
        }
        if ($question->qtype === 'matching') {
            $run['answers'][$questionId]['given_pairs'] = $pairs;
        }
        if ($question->qtype === 'ordering') {
            $run['answers'][$questionId]['given_order'] = $sequence;
        }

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
