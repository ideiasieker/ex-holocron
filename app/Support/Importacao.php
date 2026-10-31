<?php

namespace App\Support;

/**
 * Marca que uma importação de sistema antigo (Astrea) está em andamento.
 * Durante ela, os efeitos de criação em massa ficam desligados: pastas no
 * OneDrive (já existem), workflows, avisos de regra de rateio e de publicação
 * sem processo. A auditoria continua.
 */
class Importacao
{
    private static bool $emCurso = false;

    public static function emCurso(): bool
    {
        return self::$emCurso;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $acao
     * @return T
     */
    public static function durante(callable $acao): mixed
    {
        $anterior = self::$emCurso;
        self::$emCurso = true;

        try {
            return $acao();
        } finally {
            self::$emCurso = $anterior;
        }
    }
}
