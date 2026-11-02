<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyAccountEmail extends VerifyEmail
{
    public function toMail(mixed $notifiable): MailMessage
    {
        $data = [
            'name' => $notifiable->name,
            'title' => 'Un paso más para comenzar.',
            'body' => 'Gracias por crear tu cuenta. Confirma tu dirección de correo para acceder a tu espacio personal.',
            'action' => 'Verificar mi correo',
            'actionUrl' => $this->verificationUrl($notifiable),
            'expires' => config('auth.verification.expire', 60),
            'footer' => 'Si no has creado esta cuenta, puedes ignorar este mensaje.',
        ];

        return (new MailMessage)->subject('Confirma tu correo · El Evangelio de Cristo')->view('emails.account-action', $data)->text('emails.account-action-text', $data);
    }
}
