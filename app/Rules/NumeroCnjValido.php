<?php

namespace App\Rules;

use App\Support\NumeroCnj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Valida o número CNJ (D09): 20 dígitos, com ou sem máscara, e dígitos
 * verificadores corretos.
 */
class NumeroCnjValido implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || NumeroCnj::normalizar($value) === null) {
            $fail('O número do processo precisa ter 20 dígitos, no formato NNNNNNN-DD.AAAA.J.TR.OOOO.');

            return;
        }

        if (! NumeroCnj::valido($value)) {
            $fail('O número do processo é inválido: os dígitos verificadores não conferem.');
        }
    }
}
