<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BibleQuizController extends Controller
{
    public function index(BibleQuiz $quiz): View
    {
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

        return view('quiz', ['available' => $available, 'ready' => $ready, 'levels' => BibleQuiz::LEVELS, 'lengths' => BibleQuiz::LENGTHS, 'previewDrafts' => $previewDrafts]);
    }

    public function review(): View
    {
        abort_unless(app()->environment('local'), 404);
        $questions = BibleQuestion::where(fn ($query) => $query->where('review_status', 'pending')->orWhere('ref', 'like', 'DRAFT_%'))->with(['translations', 'options'])->orderBy('difficulty')->orderBy('ref')->get();

        return view('quiz-review', ['questions' => $questions, 'levels' => BibleQuiz::LEVELS]);
    }

    public function start(Request $request, BibleQuiz $quiz): JsonResponse
    {
        $data = $request->validate(['difficulty' => ['required', Rule::in(array_keys(BibleQuiz::LEVELS))], 'length' => ['required', 'integer', Rule::in(BibleQuiz::LENGTHS)]]);
        $run = $quiz->create($data['difficulty'], (int) $data['length']);
        $token = (string) Str::uuid();
        $runs = array_filter($request->session()->get('bible_runs', []), fn (array $saved): bool => $saved['expires'] > now()->timestamp);
        $runs[$token] = $run;
        $request->session()->put('bible_runs', array_slice($runs, -3, null, true));

        return $this->json(['token' => $token] + $quiz->state($run));
    }

    public function state(Request $request, BibleQuiz $quiz, string $token): JsonResponse
    {
        return $this->json($quiz->state($this->run($request, $token)));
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
        $request->session()->put('bible_runs.'.$token, $run);

        return $this->json($quiz->state($run));
    }

    private function run(Request $request, string $token): array
    {
        $run = $request->session()->get('bible_runs.'.$token);
        abort_if(! is_array($run) || ($run['expires'] ?? 0) <= now()->timestamp, 410, 'Esta partida ha caducado. Empieza una nueva.');

        return $run;
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }
}
