<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\ResultShare;
use App\SavedContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountActivityController extends Controller
{
    public function attempts(Request $request): View
    {
        $data = $request->validate(['difficulty' => ['nullable', Rule::in(array_keys(BibleQuiz::LEVELS))], 'page' => ['nullable', 'integer', 'min:1']]);
        $difficulty = $data['difficulty'] ?? '';
        $attempts = $request->user()->quizAttempts()->when($difficulty, fn ($query) => $query->where('difficulty', $difficulty))->orderByDesc('completed_at')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('account.attempts', ['attempts' => $attempts, 'difficulty' => $difficulty, 'levels' => BibleQuiz::LEVELS]);
    }

    public function attempt(Request $request, string $attempt): View
    {
        $result = $request->user()->quizAttempts()->findOrFail($attempt);

        return view('account.attempt', ['attempt' => $result, 'share' => app(ResultShare::class)->forScore('reto', $result->difficulty, $result->score, $result->question_count), 'levels' => BibleQuiz::LEVELS]);
    }

    public function saved(Request $request, SavedContent $content): View
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(['study', 'praise'])], 'page' => ['nullable', 'integer', 'min:1']]);
        $type = $data['type'] ?? '';
        $items = $request->user()->savedResources()->when($type, fn ($query) => $query->where('resource_type', $type))->latest('id')->paginate(12)->withQueryString();
        $items->getCollection()->transform(fn ($item): array => ['saved' => $item, 'content' => $content->resolve($item->resource_type, $item->resource_key)]);

        return view('account.saved', ['items' => $items, 'type' => $type]);
    }

    public function store(Request $request, SavedContent $content): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(['study', 'praise'])], 'key' => ['required', 'string', 'max:120']]);
        $resolved = $content->resolve($data['type'], $data['key']);
        abort_if($resolved === null, 404);
        $request->user()->savedResources()->firstOrCreate(['resource_type' => $resolved['type'], 'resource_key' => $resolved['key']]);

        return back()->with('saved_status', 'Guardado en tus favoritos.');
    }

    public function destroy(Request $request, string $favorite): RedirectResponse
    {
        $item = $request->user()->savedResources()->findOrFail($favorite);
        $item->delete();

        return back()->with('saved_status', 'Contenido quitado de tus favoritos.');
    }
}
