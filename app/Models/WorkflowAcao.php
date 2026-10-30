<?php

namespace App\Models;

use App\Enums\TipoAcaoWorkflow;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ação de um fluxo, executada na ordem (revisão 1.1, seção 7).
 */
class WorkflowAcao extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'workflow_acoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['workflow_regra_id', 'tipo', 'parametros', 'ordem'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAcaoWorkflow::class,
            'parametros' => 'array',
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
