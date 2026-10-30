<?php

namespace App\Support;

/**
 * Número único de processo do CNJ (Resolução CNJ 65/2008, D09).
 *
 * Formato: NNNNNNN-DD.AAAA.J.TR.OOOO, 20 dígitos. DD são os dígitos
 * verificadores, pelo módulo 97 (ISO 7064): o número completo, na ordem
 * NNNNNNN AAAA J TR OOOO DD, tem resto 1 na divisão por 97.
 */
class NumeroCnj
{
    /**
     * Mantém só os dígitos. Devolve null se não sobrarem exatamente 20.
     */
    public static function normalizar(?string $numero): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $numero);

        return strlen($digitos) === 20 ? $digitos : null;
    }

    public static function valido(?string $numero): bool
    {
        $digitos = self::normalizar($numero);

        if ($digitos === null) {
            return false;
        }

        return self::digitoVerificador($digitos) === substr($digitos, 7, 2);
    }

    /**
     * Calcula os dois dígitos verificadores a partir dos 20 dígitos (os
     * dígitos 8 e 9, que são o próprio DD, são ignorados).
     */
    public static function digitoVerificador(string $digitos): string
    {
        $sequencial = substr($digitos, 0, 7);
        $restante = substr($digitos, 9, 11);

        $resto = self::modulo97($sequencial.$restante.'00');

        return str_pad((string) (98 - $resto), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Aplica a máscara NNNNNNN-DD.AAAA.J.TR.OOOO. Devolve null se o número
     * não tiver 20 dígitos.
     */
    public static function formatar(?string $numero): ?string
    {
        $digitos = self::normalizar($numero);

        if ($digitos === null) {
            return null;
        }

        return sprintf(
            '%s-%s.%s.%s.%s.%s',
            substr($digitos, 0, 7),
            substr($digitos, 7, 2),
            substr($digitos, 9, 4),
            substr($digitos, 13, 1),
            substr($digitos, 14, 2),
            substr($digitos, 16, 4),
        );
    }

    /**
     * Resto da divisão por 97 de um número longo demais para inteiro,
     * calculado em blocos.
     */
    private static function modulo97(string $numero): int
    {
        $resto = 0;

        foreach (str_split($numero, 7) as $bloco) {
            $resto = (int) (($resto.$bloco) % 97);
        }

        return $resto;
    }
}
