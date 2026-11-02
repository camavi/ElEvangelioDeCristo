<?php

namespace App;

use App\Models\User;
use Illuminate\Http\Request;

class QuizLearning
{
    public const FORMATS = ['mcq' => 'Elige una respuesta', 'true_false' => 'Verdadero o falso', 'free' => 'Respuesta escrita', 'who-am-i' => '¿Quién soy?', 'chronology' => 'Ordena la historia', 'who-said-it' => '¿Quién lo dijo?', 'complete-verse' => 'Completa el versículo', 'matching' => 'Relaciona las parejas', 'odd-one-out' => 'Encuentra el intruso', 'where-event' => '¿Dónde ocurrió?', 'multi-select' => 'Selección múltiple', 'lectura-atenta' => 'Lectura atenta'];

    public function __construct(private BibleQuiz $quiz) {}

    public function fingerprint(string $prompt): string
    {
        return hash('sha256', $this->quiz->normalize(str_replace([' (Reina-Valera 1909)', ' de la Reina-Valera 1909'], '', $prompt)));
    }

    /** @return array{seen: array<string, int>, formats: array<string, array{questions: int, correct: int}>, pending: array<string, array{question: array, difficulty: string}>} */
    public function progress(User $user): array
    {
        $seen = $formats = $pending = [];
        foreach ($user->quizAttempts()->select(['id', 'difficulty', 'question_snapshot', 'answers', 'completed_at'])->orderBy('completed_at')->orderBy('id')->cursor() as $attempt) {
            $snapshot = [];
            foreach ($attempt->question_snapshot ?? [] as $question) {
                $translation = collect($question['translations'] ?? [])->firstWhere('lang', 'es');
                if ($translation && isset($translation['prompt'])) {
                    $snapshot[$this->fingerprint($translation['prompt'])] = $question;
                }
            }
            foreach ($attempt->answers ?? [] as $answer) {
                if (! isset($answer['prompt'], $answer['correct'])) {
                    continue;
                }
                $key = $this->fingerprint($answer['prompt']);
                $seen[$key] = ($seen[$key] ?? 0) + 1;
                $question = $snapshot[$key] ?? null;
                if ($answer['correct']) {
                    unset($pending[$key]);
                } elseif ($question) {
                    $pending[$key] = ['question' => $question, 'difficulty' => $attempt->difficulty];
                }
                if (! $question) {
                    continue;
                }
                $format = collect($question['tags'] ?? [])->first(fn (string $tag): bool => isset(self::FORMATS[$tag])) ?? $question['qtype'];
                if (! isset(self::FORMATS[$format])) {
                    continue;
                }
                $formats[$format] ??= ['questions' => 0, 'correct' => 0];
                $formats[$format]['questions']++;
                $formats[$format]['correct'] += (int) $answer['correct'];
            }
        }

        return compact('seen', 'formats', 'pending');
    }

    /** @return array<string, int> */
    public function seen(Request $request): array
    {
        $seen = $request->user()?->hasVerifiedEmail() ? $this->progress($request->user())['seen'] : [];
        foreach ($request->session()->get($this->sessionKey($request), []) as $key => $value) {
            $seen[$key] = max($seen[$key] ?? 0, 1);
        }

        return $seen;
    }

    public function remember(Request $request, string $prompt): void
    {
        $seen = $request->session()->get($this->sessionKey($request), []);
        $key = $this->fingerprint($prompt);
        unset($seen[$key]);
        $seen[$key] = 1;
        $request->session()->put($this->sessionKey($request), array_slice($seen, -1200, null, true));
    }

    private function sessionKey(Request $request): string
    {
        return 'quiz_seen.'.($request->user()?->id ?? 'guest');
    }
}
