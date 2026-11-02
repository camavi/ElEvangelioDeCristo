<?php

namespace App\Http\Controllers\Auth;

use App\AccountMailDelivery;
use App\AccountPasswordRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, AccountMailDelivery $delivery): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', ...AccountPasswordRules::rules()],
        ]);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        $sent = $delivery->send(fn () => event(new Registered($user)));

        return redirect()->route('verification.notice')->with($sent ? 'status' : 'warning', $sent
            ? 'Tu cuenta está creada. Te hemos enviado un enlace para verificar tu correo.'
            : 'Tu cuenta está creada, pero no pudimos enviar el correo. Puedes volver a solicitarlo desde aquí.');
    }
}
