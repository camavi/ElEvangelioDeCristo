<?php

namespace App;

use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccountMailDelivery
{
    public function send(Closure $callback): bool
    {
        try {
            $callback();

            return true;
        } catch (Throwable $exception) {
            Log::warning('Account email delivery failed', ['exception_type' => $exception::class]);

            return false;
        }
    }
}
