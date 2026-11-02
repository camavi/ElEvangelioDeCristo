<?php

use App\Http\Controllers\BibleQuizController;
use App\Http\Controllers\MailDiagnosticsController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\QuizChallengeController;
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

Route::get('/reto/{challenge}', [QuizChallengeController::class, 'show'])->whereUuid('challenge')->name('quiz.challenge');

Route::get('/preguntas-biblicas', [BibleQuizController::class, 'index'])->name('quiz');
Route::permanentRedirect('/question', '/preguntas-biblicas');
Route::post('/preguntas-biblicas/partidas', [BibleQuizController::class, 'start'])->middleware('throttle:20,1')->block()->middleware('auth.session')->name('quiz.start');
Route::get('/preguntas-biblicas/partidas/{token}', [BibleQuizController::class, 'state'])->whereUuid('token')->middleware('auth.session')->name('quiz.state');
Route::post('/preguntas-biblicas/partidas/{token}/respuesta', [BibleQuizController::class, 'answer'])->whereUuid('token')->middleware('throttle:90,1')->block()->middleware('auth.session')->name('quiz.answer');
Route::post('/preguntas-biblicas/partidas/{token}/siguiente', [BibleQuizController::class, 'next'])->whereUuid('token')->middleware('throttle:90,1')->block()->middleware('auth.session')->name('quiz.next');

Route::get('/preguntas-biblicas/revision', [BibleQuizController::class, 'review'])->name('quiz.review');

Route::get('/herramientas/correo', [MailDiagnosticsController::class, 'show'])->middleware(['signed', 'throttle:30,1,mail-test-view'])->name('mail.diagnostics');
Route::post('/herramientas/correo', [MailDiagnosticsController::class, 'send'])->middleware(['signed', 'throttle:3,1,mail-test-send'])->name('mail.diagnostics.send');

require __DIR__.'/auth.php';
