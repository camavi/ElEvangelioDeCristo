<?php

use App\DailyReadings;
use App\Http\Controllers\BibleQuizController;
use App\Http\Controllers\DailyReadingAudioController;
use App\Http\Controllers\DailyReadingController;
use App\Http\Controllers\LiveQuizController;
use App\Http\Controllers\MailDiagnosticsController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\QuizChallengeController;
use App\Http\Controllers\SharedResultController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (DailyReadings $daily) => view('home', ['studies' => config('content'), 'dailyReading' => $daily->publicReading()]))->name('home');
Route::get('/una-palabra-para-hoy/audio/{day}', [DailyReadingAudioController::class, 'show'])->where('day', '[0-9]{2}-[0-9]{2}')->name('daily.audio');
Route::get('/una-palabra-para-hoy', [DailyReadingController::class, 'show'])->name('daily');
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
Route::view('/cookies', 'cookies')->name('cookies');

Route::get('/reto/{challenge}', [QuizChallengeController::class, 'show'])->whereUuid('challenge')->name('quiz.challenge');

Route::get('/resultado/{mode}/{difficulty}/{score}/{total}', [SharedResultController::class, 'show'])->where('mode', 'reto|batalla')->whereNumber('score')->whereNumber('total')->middleware('signed:fbclid,utm_source,utm_medium,utm_campaign,utm_content,utm_term')->name('result.shared');

Route::get('/reto-en-vivo', [LiveQuizController::class, 'index'])->name('live.index');
Route::post('/reto-en-vivo', [LiveQuizController::class, 'create'])->middleware(['auth', 'auth.session', 'verified', 'throttle:3,1,live-create'])->block()->name('live.create');
Route::get('/reto-en-vivo/{code}', [LiveQuizController::class, 'show'])->whereUuid('code')->name('live.show');
Route::get('/reto-en-vivo/{code}/estado', [LiveQuizController::class, 'state'])->whereUuid('code')->middleware(['auth.session', 'throttle:live-state'])->name('live.state');
Route::post('/reto-en-vivo/{code}/entrar', [LiveQuizController::class, 'join'])->whereUuid('code')->middleware(['auth.session', 'throttle:10,1,live-join'])->block()->name('live.join');
Route::post('/reto-en-vivo/{code}/iniciar', [LiveQuizController::class, 'start'])->whereUuid('code')->middleware(['auth.session', 'throttle:10,1,live-start'])->block()->name('live.start');
Route::post('/reto-en-vivo/{code}/respuesta', [LiveQuizController::class, 'answer'])->whereUuid('code')->middleware(['auth.session', 'throttle:90,1,live-answer'])->block()->name('live.answer');

Route::get('/preguntas-biblicas/audio/{ref}/{file}', [BibleQuizController::class, 'audio'])
    ->where(['ref' => '[A-Za-z0-9_-]+', 'file' => '[A-Za-z0-9_-]+\.mp3'])->name('quiz.audio');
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
