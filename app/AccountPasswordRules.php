<?php

namespace App;

use Closure;
use Illuminate\Validation\Rules\Password;

class AccountPasswordRules
{
    public static function rules(): array
    {
        return [Password::min(12)->letters()->numbers(), function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('La contraseña es demasiado larga o contiene caracteres no válidos. Usa una contraseña más corta.');
            }
        }];
    }
}
