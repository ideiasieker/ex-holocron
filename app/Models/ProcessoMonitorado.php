<?php

namespace App\Models;

use App\Enums\FontePublicacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Processo acompanhado pelo coletor de andamentos (DataJud, Comunica).
 * A consulta em si entra na Fase 4.
 */
class ProcessoMonitorado extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'processos_monitorados';

    /**
     * @var list<string>
     */
    protected $fillable = ['processo_id', 'fonte', 'ativo', 'ultima_consulta_em', 'proxima_consulta_em', 'falhas_seguidas', 'ultimo_erro'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fonte' => FontePublicacao::class,
            'ativo' => 'boolean',
            'ultima_consulta_em' => 'datetime',
            'proxima_consulta_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }
}
