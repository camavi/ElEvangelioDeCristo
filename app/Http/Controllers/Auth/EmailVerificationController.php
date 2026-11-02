<?php

namespace App\Http\Controllers\Auth;

use App\AccountMailDelivery;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', 'Tu correo está verificado. ¡Bienvenido a tu espacio!');
    }

    public function resend(Request $request, AccountMailDelivery $delivery): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        $sent = $delivery->send(fn () => $request->user()->sendEmailVerificationNotification());

        return back()->with($sent ? 'status' : 'warning', $sent ? 'Hemos enviado un nuevo enlace. Revisa tu correo y la carpeta de spam.' : 'No pudimos enviar el correo. Inténtalo más tarde.');
    }
}
