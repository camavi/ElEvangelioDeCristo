<?php

namespace App\Http\Controllers;

use App\AccountMailDelivery;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserAdminController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['verified', 'pending'])]]);
        $users = User::query()
            ->when($filters['q'] ?? null, fn (Builder $query, string $search): Builder => $query->where(fn (Builder $query): Builder => $query->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')))
            ->when(($filters['status'] ?? null) === 'verified', fn (Builder $query): Builder => $query->whereNotNull('email_verified_at'))
            ->when(($filters['status'] ?? null) === 'pending', fn (Builder $query): Builder => $query->whereNull('email_verified_at'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('account.users', compact('users', 'filters'));
    }

    public function edit(User $user): View
    {
        return view('account.user-edit', compact('user'));
    }

    public function update(Request $request, User $user, AccountMailDelivery $delivery): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($user)]]);
        $changedEmail = $data['email'] !== $user->email;
        abort_if($changedEmail && $user->is($request->user()), 403, 'No puedes cambiar el correo del administrador.');
        DB::transaction(function () use ($user, $data, $changedEmail): void {
            if ($changedEmail) {
                Password::broker()->deleteToken($user);
                $user->forceFill(['email_verified_at' => null, 'remember_token' => Str::random(60)]);
            }
            $user->fill($data)->save();
        });
        if ($changedEmail) {
            $sent = $delivery->send(fn () => $user->sendEmailVerificationNotification());

            return $this->mailResult($sent, 'Datos guardados. ', 'Datos guardados, pero no pudimos enviar el correo. Usa «Reenviar verificación» para intentarlo de nuevo.');
        }

        return back()->with('status', 'Datos del usuario actualizados.');
    }

    public function resend(User $user, AccountMailDelivery $delivery): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Este correo ya está verificado.');
        }
        $sent = $delivery->send(fn () => $user->sendEmailVerificationNotification());

        return $this->mailResult($sent);
    }

    private function mailResult(bool $sent, string $prefix = '', string $failure = 'No pudimos enviar el correo. Inténtalo más tarde.'): RedirectResponse
    {
        if (! $sent) {
            return back()->with('warning', $failure);
        }
        $mailer = (string) config('mail.default');
        $transport = config("mail.mailers.$mailer.transport");
        if (in_array($transport, ['log', 'array'], true)) {
            return back()->with('warning', $prefix.'No se ha enviado un correo real: el transporte activo es «'.$transport.'». Configura SMTP en el servidor.');
        }

        return back()->with('status', $prefix.'Solicitud de envío procesada. Esto no confirma la llegada a la bandeja de entrada; revisa también la carpeta de spam.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'No puedes eliminar tu cuenta de administrador.');
        $request->validate(['confirmation_email' => ['required', 'string', Rule::in([$user->email])]], ['confirmation_email.in' => 'Escribe el correo exacto del usuario para confirmar la eliminación.']);
        DB::transaction(function () use ($user): void {
            Password::broker()->deleteToken($user);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
            $user->delete();
        });

        return redirect()->route('account.users')->with('status', 'Usuario eliminado junto con sus retos, favoritos y salas.');
    }
}
