<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\QuizAttempt;
use App\QuizAudio;
use App\QuizLearning;
use App\ResultShare;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BibleQuizController extends Controller
{
    public function index(Request $request, BibleQuiz $quiz): View|RedirectResponse
    {
        if ($request->filled('repaso') && ! $request->routeIs('account.practice')) {
            return redirect()->route('account.practice', ['repaso' => $request->input('repaso')]);
        }
        $ready = true;
        $previewDrafts = false;
        try {
            $available = $quiz->availability();
            $previewDrafts = app()->environment('local') && BibleQuestion::where('review_status', 'pending')->exists();
        } catch (QueryException $exception) {
            report($exception);
            $available = array_fill_keys(array_keys(BibleQuiz::LEVELS), 0);
            $ready = false;
        }

        $practice = null;
        if ($request->filled('repaso')) {
            abort_unless($request->user()?->hasVerifiedEmail(), 403);
            $data = $request->validate(['repaso' => ['required', Rule::in(array_keys(BibleQuiz::LEVELS))]]);
            $practice = ['difficulty' => $data['repaso'], 'count' => min(20, count($this->practiceQuestions($request, $data['repaso'])))];
        }

        return view('quiz', ['available' => $available, 'ready' => $ready, 'levels' => BibleQuiz::LEVELS, 'lengths' => BibleQuiz::LENGTHS, 'previewDrafts' => $previewDrafts, 'practice' => $practice]);
    }

    public function audio(string $ref, string $file): BinaryFileResponse
    {
        $path = QuizAudio::root().'/'.$ref.'/'.$file;
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'audio/mpeg']);
    }

    public function review(): View
    {
        abort_unless(app()->environment('local'), 404);
        $questions = BibleQuestion::where(fn ($query) => $query->where('review_status', 'pending')->orWhere('ref', 'like', 'DRAFT_%')->orWhere('ref', 'like', 'DETAIL_%')->orWhere('ref', 'like', 'WHOAMI_%')->orWhere('ref', 'like', 'ORDER_%')->orWhere('ref', 'like', 'SPEAKER_%')->orWhere('ref', 'like', 'VERSE_%')->orWhere('ref', 'like', 'MATCH_%')->orWhere('ref', 'like', 'ODD_%')->orWhere('ref', 'like', 'WHERE_%')->orWhere('ref', 'like', 'MULTI_%')->orWhere('ref', 'like', 'EXPAND_%')->orWhere('ref', 'like', 'GROW_%')->orWhere('ref', 'like', 'FINAL_%'))->with(['translations', 'options'])->orderBy('difficulty')->orderBy('ref')->get();

        return view('quiz-review', ['questions' => $questions, 'levels' => BibleQuiz::LEVELS]);
    }

    public function start(Request $request, BibleQuiz $quiz): JsonResponse
    {
        if ($request->filled('challenge')) {
            $data = $request->validate(['challenge' => ['required', 'uuid']]);
            $challenge = QuizAttempt::where('challenge_uuid', $data['challenge'])->whereNotNull('question_snapshot')->firstOrFail();
            $run = $quiz->challengeRun($challenge->question_snapshot, $challenge->difficulty);
            $run['challenge'] = ['name' => $challenge->challenge_name, 'score' => $challenge->score];
        } elseif ($request->input('mode') === 'audio-pilot') {
            abort_unless(app()->environment('local'), 404);
            $refs = array_map(fn (string $path): string => basename(dirname($path)), glob(QuizAudio::root().'/*/manifest.json'));
            $questions = BibleQuestion::whereIn('ref', $refs)->where('is_active', true)->where('review_status', 'approved')->with(['translations', 'options'])->orderBy('id')->limit(10)->get();
            abort_if($questions->isEmpty(), 409, 'El piloto todavía no tiene audios.');
            $run = $quiz->challengeRun($questions->keyBy('id')->toArray(), 'easy');
        } elseif ($request->input('mode') === 'practice') {
            abort_unless($request->user()?->hasVerifiedEmail(), 403);
            $data = $request->validate(['difficulty' => ['required', Rule::in(array_keys(BibleQuiz::LEVELS))]]);
            $snapshot = array_slice($this->practiceQuestions($request, $data['difficulty']), 0, 20, true);
            if ($snapshot === []) {
                throw ValidationException::withMessages(['difficulty' => 'No tienes preguntas pendientes de repaso en este nivel.']);
            }
            $run = $quiz->challengeRun($snapshot, $data['difficulty']);
            $run['practice'] = true;
        } else {
            $data = $request->validate(['difficulty' => ['required', Rule::in(array_keys(BibleQuiz::LEVELS))], 'length' => ['required', 'integer', Rule::in(BibleQuiz::LENGTHS)]]);
            $run = $quiz->create($data['difficulty'], (int) $data['length'], app(QuizLearning::class)->seen($request));
        }
        $run['user_id'] = $request->user()?->hasVerifiedEmail() ? $request->user()->id : null;
        $run['started_at'] = now()->toIso8601String();
        $token = (string) Str::uuid();
        $runs = array_filter($request->session()->get('bible_runs', []), fn (array $saved): bool => $saved['expires'] > now()->timestamp);
        $runs[$token] = $run;
        $request->session()->put('bible_runs', array_slice($runs, -3, null, true));

        return $this->json(['token' => $token] + $quiz->state($run));
    }

    public function state(Request $request, BibleQuiz $quiz, string $token): JsonResponse
    {
        $run = $this->run($request, $token);

        return $this->json($this->publicState($quiz, $run));
    }

    public function answer(Request $request, BibleQuiz $quiz, string $token): JsonResponse
    {
        $run = $this->run($request, $token);
        $data = $request->validate(['question_id' => ['required', 'integer'], 'answer' => ['required', 'string', 'max:300']]);
        $run = $quiz->answer($run, (int) $data['question_id'], $data['answer']);
        $request->session()->put('bible_runs.'.$token, $run);

        return $this->json($quiz->state($run));
    }

    public function next(Request $request, BibleQuiz $quiz, string $token): JsonResponse
    {
        $data = $request->validate(['question_id' => ['required', 'integer']]);
        $run = $quiz->next($this->run($request, $token), (int) $data['question_id']);
        $state = $quiz->state($run);
        if ($state['finished'] && ($run['user_id'] ?? null) !== null && $request->user()?->hasVerifiedEmail()) {
            $attempt = $request->user()->quizAttempts()->firstOrCreate(['run_uuid' => $token], [
                'difficulty' => $run['difficulty'], 'question_count' => $state['total'], 'score' => $state['score'],
                'challenge_opponent' => $run['challenge'] ?? null, 'question_snapshot' => $run['snapshot'] ?? null, 'answers' => $state['review'], 'started_at' => $run['started_at'], 'completed_at' => now(),
            ]);
            $run['attempt_id'] = $attempt->id;
        }
        $request->session()->put('bible_runs.'.$token, $run);

        return $this->json($this->publicState($quiz, $run));
    }

    private function run(Request $request, string $token): array
    {
        $run = $request->session()->get('bible_runs.'.$token);
        abort_if(! is_array($run) || ($run['expires'] ?? 0) <= now()->timestamp, 410, 'Esta partida ha caducado. Empieza una nueva.');

        abort_if(($run['user_id'] ?? null) !== null && $run['user_id'] !== $request->user()?->id, 410, 'Esta partida pertenece a otra sesión. Empieza una nueva.');

        return $run;
    }

    private function publicState(BibleQuiz $quiz, array $run): array
    {
        $state = $quiz->state($run);
        if ($state['finished']) {
            $state['share'] = app(ResultShare::class)->forScore('reto', $run['difficulty'], $state['score'], $state['total']);
            $state['challenge'] = $run['challenge'] ?? null;
            $state['history_saved'] = isset($run['attempt_id']);
            $state['history_url'] = isset($run['attempt_id']) ? route('account.attempt', $run['attempt_id']) : null;
        }

        return $state;
    }

    private function json(array $data): JsonResponse
    {
        if (isset($data['question']['prompt'])) {
            app(QuizLearning::class)->remember(request(), $data['question']['prompt']);
        }

        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }

    private function practiceQuestions(Request $request, string $difficulty): array
    {
        return collect(app(QuizLearning::class)->progress($request->user())['pending'])->where('difficulty', $difficulty)
            ->pluck('question')->keyBy('id')->all();
    }
}
