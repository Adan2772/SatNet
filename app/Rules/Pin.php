<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * PIN de 4 dígitos para entrar al panel. Se rechazan los más fáciles de adivinar:
 * todos iguales (1111) y escaleras (1234, 4321, 0123…).
 */
class Pin implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pin = (string) $value;

        if (! preg_match('/^\d{4}$/', $pin)) {
            $fail('El PIN debe tener exactamente 4 números.');

            return;
        }

        $digitos = array_map('intval', str_split($pin));
        $pasos = array_unique([$digitos[1] - $digitos[0], $digitos[2] - $digitos[1], $digitos[3] - $digitos[2]]);

        if (count($pasos) === 1 && in_array($pasos[0], [-1, 0, 1], true)) {
            $fail('Ese PIN es muy fácil de adivinar (números iguales o seguidos). Elige otro.');
        }
    }
}
