<?php

use App\Http\Controllers\MusicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['studies' => config('content')]))->name('home');
Route::get('/estudios', function (Request $request) {
    $query = trim((string) $request->query('q', ''));
    $studies = collect(config('content'))->filter(fn ($study) => $query === '' || mb_stripos($study['title'].' '.$study['description'].' '.$study['category'], $query) !== false);

    return view('studies', compact('studies', 'query'));
})->name('studies');
Route::get('/estudios/{slug}', function (string $slug) {
    $studies = config('content');
    abort_unless(isset($studies[$slug]), 404);

    return view('article', ['study' => $studies[$slug]]);
})->name('study');
Route::get('/el-evangelio', fn () => view('article', ['study' => config('content.que-es-el-evangelio')]))->name('gospel');
Route::get('/alabanzas', [MusicController::class, 'index'])->name('music');
Route::permanentRedirect('/listPraise', '/alabanzas');
Route::get('/praise/{id}/{slug?}', [MusicController::class, 'show'])->whereNumber('id')->name('praise');
Route::view('/nosotros', 'about')->name('about');
