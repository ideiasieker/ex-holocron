<?php

namespace App\Models;

use App\Enums\FontePublicacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuração de um coletor de publicações ou andamentos (ex.: busca no
 * DJEN pelos números de OAB do escritório). Credenciais ficam no .env.
 * A execução entra na Fase 4.
 */
class IntegracaoColeta extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'integracoes_coleta';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'fonte', 'parametros', 'ativo', 'ultima_execucao_em', 'ultimo_resultado', 'ultimo_erro'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fonte' => FontePublicacao::class,
            'parametros' => 'array',
            'ativo' => 'boolean',
            'ultima_execucao_em' => 'datetime',
            'ultimo_resultado' => 'array',
        ];
    }
}
