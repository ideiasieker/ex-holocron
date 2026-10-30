<?php

namespace App\Models;

use App\Enums\GatilhoWorkflow;
use App\Enums\GrupoWorkflow;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fluxo de tarefas: quando o gatilho acontece e a condição bate, as ações
 * rodam em ordem, pelo worker de fila (D10; núcleo D-63b).
 */
class WorkflowRegra extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    protected $table = 'workflow_regras';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'grupo', 'gatilho', 'condicao', 'ativo', 'criado_por', 'desativado_por', 'desativado_em'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'grupo' => GrupoWorkflow::class,
            'gatilho' => GatilhoWorkflow::class,
            'condicao' => 'array',
            'ativo' => 'boolean',
            'desativado_em' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }

    /**
     * Condição simples: cada chave do contexto precisa ter o valor indicado
     * (ou um dos valores, se for lista). Sem condição, sempre vale.
     *
     * @param  array<string, mixed>  $contexto
     */
    public function condicaoAtendida(array $contexto): bool
    {
        foreach ($this->condicao ?? [] as $chave => $esperado) {
            $valor = $contexto[$chave] ?? null;

            if (is_array($esperado) ? ! in_array($valor, $esperado, false) : $valor != $esperado) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return HasMany<WorkflowAcao, $this>
     */
    public function acoes(): HasMany
    {
        return $this->hasMany(WorkflowAcao::class)->orderBy('ordem');
    }

    /**
     * @return HasMany<WorkflowExecucao, $this>
     */
    public function execucoes(): HasMany
    {
        return $this->hasMany(WorkflowExecucao::class);
    }
}
