<?php

namespace App\Support;

/**
 * Valor em reais digitado no formulário.
 */
class Dinheiro
{
    /**
     * "1.500,00", "1500,5", "1.500" ou "1500" viram "1500.00". Valor
     * inválido ou negativo vira null.
     */
    public static function paraDecimal(?string $texto): ?string
    {
        $limpo = str_replace(['R$', ' ', "\u{00A0}"], '', trim((string) $texto));

        if (str_contains($limpo, ',')) {
            $limpo = str_replace(['.', ','], ['', '.'], $limpo);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $limpo) === 1) {
            // "1.500" é mil e quinhentos, não um e meio.
            $limpo = str_replace('.', '', $limpo);
        }

        if (! is_numeric($limpo) || (float) $limpo < 0) {
            return null;
        }

        return number_format((float) $limpo, 2, '.', '');
    }
}
