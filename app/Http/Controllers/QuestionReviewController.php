<?php

namespace App\Http\Controllers;

use App\BibleQuestionReview;
use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\QuizLearning;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionReviewController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $this->filters($request);
        $all = BibleQuestion::whereIn('id', $this->representatives());
        $totals = ['all' => (clone $all)->count(), 'checked' => (clone $all)->whereNotNull('editorial_checked_at')->whereColumn('editorial_checked_hash', 'editorial_content_hash')->count()];
        $source = BibleQuestion::query()->whereHas('translations', fn ($query) => $query->where('lang', 'es'));
        if ($filters['difficulty'] ?? null) {
            $source->where('difficulty', $filters['difficulty']);
        }
        if ($filters['q'] ?? null) {
            $search = '%'.$filters['q'].'%';
            $source->where(fn ($query) => $query->where('ref', 'like', $search)->orWhere('verses', 'like', $search)->orWhereHas('translations', fn ($translation) => $translation->where('lang', 'es')->where('prompt', 'like', $search)));
        }
        if ($filters['format'] ?? null) {
            if (in_array($filters['format'], ['mcq', 'free', 'true_false'], true)) {
                $source->where('qtype', $filters['format']);
            } else {
                $source->whereJsonContains('tags', $filters['format']);
            }
        }
        $query = BibleQuestion::whereIn('id', $source->selectRaw('MIN(id)')->groupByRaw('COALESCE(editorial_content_hash, ref)'));
        if (($filters['status'] ?? '') === 'checked') {
            $query->whereNotNull('editorial_checked_at')->whereColumn('editorial_checked_hash', 'editorial_content_hash');
        } elseif (($filters['status'] ?? '') === 'pending') {
            $query->where(fn ($pending) => $pending->whereNull('editorial_checked_at')->orWhereNull('editorial_content_hash')->orWhereNull('editorial_checked_hash')->orWhereColumn('editorial_checked_hash', '!=', 'editorial_content_hash'));
        }
        $questions = $query->with(['translations' => fn ($query) => $query->where('lang', 'es'), 'options', 'editorialReviewer'])->orderBy('id')->paginate(20)->withQueryString();
        if ($questions->currentPage() > $questions->lastPage()) {
            return redirect()->route('account.questions', array_merge($filters, ['page' => $questions->lastPage()]));
        }
        $levelsByHash = BibleQuestion::whereIn('editorial_content_hash', $questions->pluck('editorial_content_hash')->filter())->select(['editorial_content_hash', 'difficulty'])->distinct()->get()->groupBy('editorial_content_hash');
        $formats = QuizLearning::FORMATS;
        $formats['mcq'] = 'Opción única (todos los formatos)';

        return view('account.questions', ['questions' => $questions, 'filters' => $filters, 'totals' => $totals, 'levels' => BibleQuiz::LEVELS, 'levelsByHash' => $levelsByHash, 'formats' => $formats, 'review' => app(BibleQuestionReview::class)]);
    }

    public function update(Request $request, BibleQuestion $question, BibleQuestionReview $review): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['checked' => ['required', 'boolean'], 'content_hash' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']]);
        $filters = $this->filters($request);
        DB::transaction(function () use ($request, $question, $review, $data): void {
            $current = BibleQuestion::whereKey($question->id)->lockForUpdate()->firstOrFail()->load(['translations', 'options']);
            $hash = $review->contentHash($current);
            if (! hash_equals($hash, $data['content_hash'])) {
                throw ValidationException::withMessages(['review' => 'La pregunta o sus respuestas han cambiado. Revisa la versión actual antes de marcarla.']);
            }
            $current->forceFill(['editorial_content_hash' => $hash])->save();
            BibleQuestion::where('editorial_content_hash', $hash)->update([
                'editorial_checked_hash' => $data['checked'] ? $hash : null,
                'editorial_checked_at' => $data['checked'] ? now() : null,
                'editorial_checked_by' => $data['checked'] ? $request->user()->id : null,
            ]);
        });

        if ($request->expectsJson()) {
            $question->refresh();
            $all = BibleQuestion::whereIn('id', $this->representatives());
            $total = (clone $all)->count();
            $checked = (clone $all)->whereNotNull('editorial_checked_at')->whereColumn('editorial_checked_hash', 'editorial_content_hash')->count();

            return response()->json([
                'checked' => $question->isEditoriallyChecked(),
                'audit' => $question->isEditoriallyChecked() ? 'Revisada por '.$request->user()->name.' · '.$question->editorial_checked_at->format('d/m/Y H:i T') : '',
                'totals' => ['checked' => $checked, 'pending' => $total - $checked],
            ])->header('Cache-Control', 'no-store, private');
        }

        return redirect(route('account.questions', $filters).'#question-'.$question->id)->with('status', $data['checked'] ? 'Pregunta marcada como revisada.' : 'La pregunta vuelve a estar pendiente de revisión.');
    }

    private function representatives(): Builder
    {
        return BibleQuestion::whereHas('translations', fn ($query) => $query->where('lang', 'es'))->selectRaw('MIN(id)')->groupByRaw('COALESCE(editorial_content_hash, ref)');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'difficulty' => ['nullable', 'string', Rule::in(array_keys(BibleQuiz::LEVELS))],
            'format' => ['nullable', 'string', Rule::in(array_keys(QuizLearning::FORMATS))],
            'status' => ['nullable', Rule::in(['all', 'pending', 'checked'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
