<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword
{
    public function toMail(mixed $notifiable): MailMessage
    {
        $data = [
            'name' => $notifiable->name,
            'title' => 'Volvamos a abrir tu camino.',
            'body' => 'Hemos recibido una solicitud para restablecer la contraseña de tu cuenta. Pulsa el botón para elegir una nueva.',
            'action' => 'Elegir nueva contraseña',
            'actionUrl' => $this->resetUrl($notifiable),
            'expires' => config('auth.passwords.users.expire', 60),
            'footer' => 'Si no has solicitado este cambio, ignora este mensaje. Tu contraseña seguirá siendo la misma.',
        ];

        return (new MailMessage)->subject('Restablece tu contraseña · El Evangelio de Cristo')->view('emails.account-action', $data)->text('emails.account-action-text', $data);
    }
}
