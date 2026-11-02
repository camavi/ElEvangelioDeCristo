<?php

namespace App\Http\Controllers\Auth;

use App\AccountMailDelivery;
use App\AccountPasswordRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;

class PasswordRecoveryController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request, AccountMailDelivery $delivery): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        $delivery->send(fn () => Broker::sendResetLink($data));

        return back()->with('status', 'Si existe una cuenta con ese correo, recibirás un enlace para restablecer tu contraseña. Revisa también spam.');
    }

    public function reset(Request $request, string $token): View
    {
        $email = $request->query('email', '');

        return view('auth.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate(['token' => ['required', 'string', 'max:255'], 'email' => ['required', 'email:rfc', 'max:254'], 'password' => ['required', 'confirmed', ...AccountPasswordRules::rules()]]);
        $status = Broker::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Broker::PasswordReset) {
            return back()->withErrors(['email' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.'])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('status', 'Tu contraseña se ha actualizado. Ya puedes iniciar sesión.');
    }
}
