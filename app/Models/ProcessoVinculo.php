<?php

namespace App\Models;

use App\Enums\TipoVinculoProcesso;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Recurso, desdobramento ou apenso ligado ao processo de origem
 * (especificação 8.1).
 */
class ProcessoVinculo extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'processo_vinculos';

    /**
     * @var list<string>
     */
    protected $fillable = ['processo_principal_id', 'processo_id', 'tipo', 'observacao', 'criado_por'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['tipo' => TipoVinculoProcesso::class];
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function principal(): BelongsTo
    {
        return $this->belongsTo(Processo::class, 'processo_principal_id');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }
}
