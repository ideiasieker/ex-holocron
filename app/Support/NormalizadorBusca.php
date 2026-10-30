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
}
