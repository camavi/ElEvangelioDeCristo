<?php

namespace App\Http\Controllers;

use App\Mail\ServerTestMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class MailDiagnosticsController extends Controller
{
    public function show(Request $request): Response
    {
        return response()->view('mail-diagnostics', [
            'recipient' => $this->recipient($request),
            'formUrl' => $request->fullUrl(),
            'smtp' => $this->settings(),
        ])->withHeaders($this->headers());
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['recipient' => ['required', 'email:rfc', 'max:254']]);
        $recipient = $data['recipient'];
        $settings = $this->settings();
        if ($settings['mailer'] !== 'smtp') {
            return $this->back($request)->withErrors(['smtp' => 'Configura MAIL_MAILER=smtp en el servidor. El modo log o array no envía un correo real.']);
        }
        if (! filter_var($settings['from'], FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($settings['from']), '@example.com')) {
            return $this->back($request)->withErrors(['smtp' => 'Configura MAIL_FROM_ADDRESS con una dirección real autorizada por tu proveedor de correo.']);
        }
        if ($settings['sender_domain_mismatch']) {
            return $this->back($request)->withErrors(['smtp' => 'OVH requiere que el dominio de MAIL_FROM_ADDRESS coincida con el de la cuenta SMTP. Usa como remitente la misma dirección de MAIL_USERNAME. El destinatario puede ser Gmail u otra dirección.']);
        }
        $reference = (string) Str::uuid();
        try {
            $sent = Mail::mailer('smtp')->to($recipient)->send(new ServerTestMail($reference, now()->toIso8601String()));
            if ($sent === null) {
                return $this->back($request)->withErrors(['smtp' => 'El envío fue cancelado antes de entregarse al transporte SMTP.']);
            }
        } catch (Throwable $exception) {
            [$category, $message] = $this->failure($exception);
            Log::warning('SMTP test failed', ['reference' => $reference, 'category' => $category, 'exception_type' => $exception::class]);

            return $this->back($request)->withErrors(['smtp' => $message])->with('mail_test_reference', $reference);
        }

        return $this->back($request)->with('mail_test_success', $reference)->with('mail_test_recipient', $recipient);
    }

    private function recipient(Request $request): string
    {
        $data = Validator::make($request->query(), ['to' => ['required', 'email:rfc', 'max:254']])->validate();

        return $data['to'];
    }

    private function settings(): array
    {
        $port = (int) config('mail.mailers.smtp.port');
        $host = strtolower((string) config('mail.mailers.smtp.host'));
        $username = (string) config('mail.mailers.smtp.username');
        $from = (string) config('mail.from.address');
        $ovh = $host === 'ovh.net' || str_ends_with($host, '.ovh.net');
        $mismatch = $ovh && filter_var($username, FILTER_VALIDATE_EMAIL) && filter_var($from, FILTER_VALIDATE_EMAIL)
            && strcasecmp(substr(strrchr($username, '@'), 1), substr(strrchr($from, '@'), 1)) !== 0;

        return [
            'mailer' => (string) config('mail.default'),
            'host' => (string) config('mail.mailers.smtp.host'),
            'port' => $port,
            'scheme' => config('mail.mailers.smtp.scheme') ?: ($port === 465 ? 'smtps' : 'smtp'),
            'from' => (string) config('mail.from.address'),
            'username_configured' => filled(config('mail.mailers.smtp.username')),
            'password_configured' => filled(config('mail.mailers.smtp.password')),
            'sender_domain_mismatch' => $mismatch,
        ];
    }

    private function failure(Throwable $exception): array
    {
        $message = strtolower($exception->getMessage());
        if (preg_match('/authenticat|535|534|credentials/', $message)) {
            return ['authentication', 'El servidor rechazó la autenticación. Revisa MAIL_USERNAME y la contraseña de la cuenta de correo.'];
        }
        if (preg_match('/certificate|tls|ssl|crypto/', $message)) {
            return ['tls', 'No se pudo establecer una conexión segura. Revisa el servidor, la combinación de puerto y MAIL_SCHEME y la configuración TLS del hosting.'];
        }
        if (preg_match('/timed out|timeout|connection|connect|network|resolve|getaddrinfo/', $message)) {
            return ['connection', 'No se pudo conectar con el servidor SMTP. Comprueba MAIL_HOST, MAIL_PORT y que OVH permita la conexión saliente.'];
        }
        if (preg_match('/sender|recipient|550|553|554|relay/', $message)) {
            return ['rejected', 'El servidor rechazó el remitente, el destinatario o el mensaje. Verifica que la cuenta pueda enviar con MAIL_FROM_ADDRESS.'];
        }

        return ['transport', 'El envío no se ha completado. Revisa la configuración de correo. El registro del servidor contiene la referencia de este intento, sin credenciales.'];
    }

    private function back(Request $request): RedirectResponse
    {
        return redirect()->to($request->fullUrl())->withInput($request->only('recipient'))->withHeaders($this->headers());
    }

    private function headers(): array
    {
        return ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow'];
    }
}
