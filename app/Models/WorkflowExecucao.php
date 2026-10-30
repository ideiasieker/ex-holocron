<?php

namespace App\Models;

use App\Enums\GatilhoWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de uma execução de fluxo: contexto recebido, o que foi feito e
 * eventual erro (D10: determinístico e auditável).
 */
class WorkflowExecucao extends Model
{
    protected $table = 'workflow_execucoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['workflow_regra_id', 'gatilho', 'contexto', 'resultado', 'erro', 'executado_em'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'gatilho' => GatilhoWorkflow::class,
            'contexto' => 'array',
            'resultado' => 'array',
            'executado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<WorkflowRegra, $this>
     */
    public function regra(): BelongsTo
    {
        return $this->belongsTo(WorkflowRegra::class, 'workflow_regra_id');
    }
}
