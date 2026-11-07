<?php

namespace App\Support;

/**
 * Descobre o índice do DataJud (api_publica_*) a partir do número CNJ NNNNNNN-DD.AAAA.J.TR.OOOO.
 * J é o segmento da Justiça e TR o tribunal. Só cobre os segmentos listados na wiki do DataJud.
 */
class AliasDataJud
{
    /** Código do TJ/TRE/TJM por UF (ordem da Resolução CNJ 65/2008). */
    private const UF_POR_CODIGO = [
        '01' => 'ac', '02' => 'al', '03' => 'ap', '04' => 'am', '05' => 'ba', '06' => 'ce', '07' => 'dft', '08' => 'es',
        '09' => 'go', '10' => 'ma', '11' => 'mt', '12' => 'ms', '13' => 'mg', '14' => 'pa', '15' => 'pb', '16' => 'pr',
        '17' => 'pe', '18' => 'pi', '19' => 'rj', '20' => 'rn', '21' => 'rs', '22' => 'ro', '23' => 'rr', '24' => 'sc',
        '25' => 'se', '26' => 'sp', '27' => 'to',
    ];

    /** Justiça Militar estadual: só os tribunais que a wiki lista. */
    private const MILITAR = ['13' => 'tjmmg', '21' => 'tjmrs', '26' => 'tjmsp'];

    /**
     * Indica se o número CNJ pertence ao tribunal informado (ex.: TJRJ, TRT10, TRF1, TRE-GO), sem consultar a API.
     */
    public static function pertenceAoTribunal(string $numeroCnj, string $sigla): bool
    {
        $alias = self::para($numeroCnj);

        if ($alias === null) {
            return false;
        }

        $normalizar = fn (string $texto): string => preg_replace('/([a-z]+)0+(?=\d)/', '$1', preg_replace('/[^a-z0-9]/', '', strtolower($texto)));

        return $normalizar($alias) === $normalizar($sigla);
    }

    public static function para(string $numeroCnj): ?string
    {
        $digitos = preg_replace('/\D/', '', $numeroCnj);

        if (strlen($digitos) !== 20) {
            return null;
        }

        $justica = $digitos[13];
        $tribunal = substr($digitos, 14, 2);

        return match ($justica) {
            '3' => $tribunal === '00' ? 'stj' : null,
            '4' => ctype_digit($tribunal) && $tribunal >= '01' && $tribunal <= '06' ? 'trf'.(int) $tribunal : null,
            '5' => $tribunal === '00' ? 'tst' : (($tribunal >= '01' && $tribunal <= '24') ? 'trt'.(int) $tribunal : null),
            '6' => isset(self::UF_POR_CODIGO[$tribunal]) ? 'tre-'.self::UF_POR_CODIGO[$tribunal] : null,
            '8' => isset(self::UF_POR_CODIGO[$tribunal]) ? 'tj'.self::UF_POR_CODIGO[$tribunal] : null,
            '9' => self::MILITAR[$tribunal] ?? null,
            default => null,
        };
    }
}
