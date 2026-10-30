<?php

namespace App\Support;

use App\Enums\TipoPessoa;

/**
 * Normalização de nomes (especificação 8.7): pessoa física em Title Case,
 * com as partículas em minúsculas e acentos preservados; pessoa jurídica em
 * maiúsculas.
 *
 * "TOMÁS IEKER COSTA" vira "Tomás Ieker Costa".
 * "JOÃO DA SILVA SANTOS DE ALMEIDA" vira "João da Silva Santos de Almeida".
 */
class NomeProprio
{
    private const PARTICULAS = ['da', 'das', 'de', 'des', 'di', 'do', 'dos', 'du', 'e', 'del', 'della', 'van', 'von'];

    public static function normalizar(?string $nome, ?TipoPessoa $tipo): ?string
    {
        if ($nome === null) {
            return null;
        }

        $nome = trim((string) preg_replace('/\s+/u', ' ', $nome));

        if ($nome === '') {
            return $nome;
        }

        if ($tipo === TipoPessoa::Juridica) {
            return mb_strtoupper($nome, 'UTF-8');
        }

        $palavras = explode(' ', mb_strtolower($nome, 'UTF-8'));

        foreach ($palavras as $posicao => $palavra) {
            if ($posicao > 0 && in_array($palavra, self::PARTICULAS, true)) {
                continue;
            }

            $palavras[$posicao] = self::capitalizar($palavra);
        }

        return implode(' ', $palavras);
    }

    /**
     * Primeira letra maiúscula, também depois de hífen e apóstrofo
     * ("ana-maria" vira "Ana-Maria", "d'ávila" vira "D'Ávila").
     */
    private static function capitalizar(string $palavra): string
    {
        return (string) preg_replace_callback(
            "/(^|[-'’])(\p{L})/u",
            fn (array $partes): string => $partes[1].mb_strtoupper($partes[2], 'UTF-8'),
            $palavra,
        );
    }
}
