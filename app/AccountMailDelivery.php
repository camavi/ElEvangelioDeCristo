<?php

namespace App;

use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccountMailDelivery
{
    public function send(Closure $callback): bool
    {
        $mailer = (string) config('mail.default');
        $context = ['mailer' => $mailer, 'transport' => config("mail.mailers.$mailer.transport")];
        Log::info('Account email delivery started', $context);
        try {
            $callback();

            Log::info('Account email delivery completed', $context);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Account email delivery failed', $context + ['exception_type' => $exception::class]);

            return false;
        }
    }
}
