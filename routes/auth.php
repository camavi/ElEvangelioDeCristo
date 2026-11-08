<?php

use App\Http\Controllers\AccountActivityController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BibleQuizController;
use App\Http\Controllers\DailyReadingAdminController;
use App\Http\Controllers\QuestionReviewController;
use App\Http\Controllers\QuizChallengeController;
use App\Http\Controllers\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('account.private')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/registro', [RegistrationController::class, 'create'])->name('register');
        Route::post('/registro', [RegistrationController::class, 'store'])->middleware('throttle:registration')->name('register.store');
        Route::get('/acceder', [SessionController::class, 'create'])->name('login');
        Route::post('/acceder', [SessionController::class, 'store'])->middleware('throttle:account-login')->name('login.store');
        Route::get('/recuperar-contrasena', [PasswordRecoveryController::class, 'request'])->name('password.request');
        Route::post('/recuperar-contrasena', [PasswordRecoveryController::class, 'email'])->middleware('throttle:password-recovery')->name('password.email');
        Route::get('/restablecer-contrasena/{token}', [PasswordRecoveryController::class, 'reset'])->name('password.reset');
        Route::post('/restablecer-contrasena', [PasswordRecoveryController::class, 'update'])->middleware('throttle:10,1,password-update')->name('password.update');
    });
    Route::middleware(['auth', 'auth.session'])->group(function (): void {
        Route::post('/salir', [SessionController::class, 'destroy'])->name('logout');
        Route::get('/verificar-correo', [EmailVerificationController::class, 'notice'])->name('verification.notice');
        Route::get('/verificar-correo/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1,verify-email'])->name('verification.verify');
        Route::post('/verificar-correo', [EmailVerificationController::class, 'resend'])->middleware('throttle:1,1,verify-resend')->name('verification.send');
        Route::middleware('verified')->group(function (): void {
            Route::get('/mi-espacio', [AccountController::class, 'show'])->name('dashboard');
            Route::middleware('can:manage-users')->group(function (): void {
                Route::get('/mi-espacio/usuarios', [UserAdminController::class, 'index'])->name('account.users');
                Route::get('/mi-espacio/usuarios/{user}/editar', [UserAdminController::class, 'edit'])->whereNumber('user')->name('account.users.edit');
                Route::patch('/mi-espacio/usuarios/{user}', [UserAdminController::class, 'update'])->whereNumber('user')->middleware('throttle:20,1,user-update')->block()->name('account.users.update');
                Route::post('/mi-espacio/usuarios/{user}/verificacion', [UserAdminController::class, 'resend'])->whereNumber('user')->middleware('throttle:1,1,user-verification')->block()->name('account.users.resend');
                Route::delete('/mi-espacio/usuarios/{user}', [UserAdminController::class, 'destroy'])->whereNumber('user')->middleware('throttle:10,1,user-delete')->block()->name('account.users.destroy');
            });
            Route::middleware('can:manage-daily-readings')->group(function (): void {
                Route::get('/mi-espacio/palabra', [DailyReadingAdminController::class, 'index'])->name('account.daily');
                Route::patch('/mi-espacio/palabra/configuracion', [DailyReadingAdminController::class, 'settings'])->middleware('throttle:10,1,daily-settings')->block()->name('account.daily.settings');
                Route::get('/mi-espacio/palabra/{reading}/editar', [DailyReadingAdminController::class, 'edit'])->whereNumber('reading')->name('account.daily.edit');
                Route::patch('/mi-espacio/palabra/{reading}', [DailyReadingAdminController::class, 'update'])->whereNumber('reading')->middleware('throttle:30,1,daily-edit')->block()->name('account.daily.update');
                Route::post('/mi-espacio/palabra/{reading}/aprobar', [DailyReadingAdminController::class, 'approve'])->whereNumber('reading')->middleware('throttle:30,1,daily-approve')->block()->name('account.daily.approve');
            });
            Route::get('/mi-espacio/preguntas', [QuestionReviewController::class, 'index'])->middleware('can:review-bible-questions')->name('account.questions');
            Route::patch('/mi-espacio/preguntas/{question}', [QuestionReviewController::class, 'update'])->whereNumber('question')->middleware(['can:review-bible-questions', 'throttle:60,1'])->block()->name('account.questions.update');
            Route::get('/mi-espacio/repaso', [BibleQuizController::class, 'index'])->name('account.practice');
            Route::post('/mi-espacio/retos/{attempt}/compartir', [QuizChallengeController::class, 'store'])->whereNumber('attempt')->middleware('throttle:10,1,challenge-create')->name('account.challenge');
            Route::get('/mi-espacio/retos', [AccountActivityController::class, 'attempts'])->name('account.attempts');
            Route::get('/mi-espacio/retos/{attempt}', [AccountActivityController::class, 'attempt'])->whereNumber('attempt')->name('account.attempt');
            Route::get('/mi-espacio/favoritos', [AccountActivityController::class, 'saved'])->name('account.saved');
            Route::post('/mi-espacio/favoritos', [AccountActivityController::class, 'store'])->middleware('throttle:30,1,save-resource')->name('account.save');
            Route::delete('/mi-espacio/favoritos/{favorite}', [AccountActivityController::class, 'destroy'])->whereNumber('favorite')->middleware('throttle:30,1,unsave-resource')->name('account.unsave');
            Route::patch('/mi-espacio/perfil', [AccountController::class, 'profile'])->middleware('throttle:6,1,profile-update')->name('account.profile');
            Route::put('/mi-espacio/contrasena', [AccountController::class, 'password'])->middleware('throttle:6,1,account-password')->name('account.password');
        });
    });
});
