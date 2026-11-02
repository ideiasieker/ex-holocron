<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Normaliza textos para busca: sem acentos, em minúsculas e com espaços
 * únicos (CLAUDE.md: "Busca ignora acentos e maiúsculas").
 */
class NormalizadorBusca
{
    public static function normalizar(?string $texto): ?string
    {
        if ($texto === null) {
            return null;
        }

        $semAcentos = Str::ascii($texto, 'pt_BR');

        return Str::of($semAcentos)->lower()->squish()->value();
    }

    /**
     * Dígitos do termo para buscar por CPF, CNPJ ou número CNJ. Só vale quando o termo é numérico
     * (com pontuação): "N100" não é número, então não procura "100" nos documentos.
     */
    public static function digitosDoNumero(?string $termo): string
    {
        $termo = trim((string) $termo);

        if ($termo === '' || preg_match('/^[\d\s.\-\/()]+$/', $termo) !== 1) {
            return '';
        }

        return preg_replace('/\D/', '', $termo);
    }
}
