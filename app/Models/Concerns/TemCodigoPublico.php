<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Entidade exposta a URL, integrações ou coletores (D01): o id continua
 * bigint interno, e o codigo_publico (uuid) é gerado na criação e usado
 * nas rotas.
 */
trait TemCodigoPublico
{
    use HasUuids;

    /**
     * Colunas preenchidas com uuid na criação. A chave primária fica de fora.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['codigo_publico'];
    }

    public function getRouteKeyName(): string
    {
        return 'codigo_publico';
    }
}
