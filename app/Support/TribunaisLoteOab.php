<?php

namespace App\Support;

/**
 * Tribunais que aceitam busca em lote por inscrição OAB, na ordem da busca do Astrea (07/11/2026).
 * Usado como filtro do DJEN (siglaTribunal). Lista versionada aqui, sem tabela.
 */
class TribunaisLoteOab
{
    /** @var array<int, string> */
    public const SIGLAS = [
        'JFGO', 'JFAC', 'JFAM', 'JFAP', 'JFBA', 'JFDF', 'JFES', 'JFMA', 'JFMG', 'JFMS', 'JFMT', 'JFPA',
        'JFPB', 'JFPE', 'JFPI', 'JFPR', 'JFRJ', 'JFRO', 'JFRR', 'JFRS', 'JFSC', 'JFSE', 'JFSP', 'JFTO',
        'TJGO', 'TJAC', 'TJAL', 'TJAM', 'TJAP', 'TJBA', 'TJCE', 'TJDFT', 'TJES', 'TJMA', 'TJMG', 'TJMS',
        'TJMT', 'TJPA', 'TJPB', 'TJPE', 'TJPI', 'TJPR', 'TJRJ', 'TJRN', 'TJRO', 'TJRR', 'TJRS', 'TJSC',
        'TJSE', 'TJSP', 'TJTO',
        'TRF01', 'TRF02', 'TRF03', 'TRF04', 'TRF05', 'TRF06',
        'TRT01', 'TRT02', 'TRT03', 'TRT04', 'TRT05', 'TRT06', 'TRT07', 'TRT08', 'TRT09', 'TRT10',
        'TRT12', 'TRT13', 'TRT14', 'TRT15', 'TRT16', 'TRT17', 'TRT18', 'TRT20', 'TRT21', 'TRT23',
        'TSE',
    ];

    public static function contem(?string $sigla): bool
    {
        return $sigla !== null && in_array($sigla, self::SIGLAS, true);
    }
}
