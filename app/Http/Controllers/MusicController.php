<?php

namespace App\Http\Controllers;

use App\PraiseCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MusicController extends Controller
{
    public function index(Request $request, PraiseCatalog $catalog): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = trim($validated['q'] ?? '');
        $matches = $catalog->search($query);
        $page = (int) ($validated['page'] ?? 1);
        $songs = new LengthAwarePaginator($matches->forPage($page, 9)->values(), $matches->count(), 9, $page, [
            'path' => route('music'),
            'query' => $query !== '' ? ['q' => $query] : [],
        ]);

        return view('music', ['songs' => $songs, 'query' => $query, 'total' => $catalog->all()->count()]);
    }

    public function show(PraiseCatalog $catalog, string $id, ?string $slug = null): View|RedirectResponse
    {
        $song = $catalog->find((int) $id);
        abort_if($song === null, 404);
        if ($slug !== $song['slug'] || $id !== (string) $song['id']) {
            return redirect($song['path'], 301);
        }

        return view('song', ['song' => $song]);
    }
}
