<?php

namespace App\Models;

use App\Enums\FontePublicacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Monitoramento de um processo judicial com número CNJ.
 * ativo = vinculado ao DataJud: liga ou desliga a consulta automática de movimentações (ConsultaAgendadaDataJud).
 * As publicações do DJEN são coletadas sempre, vinculado ou não (ColetarPublicacoesDosProcessos).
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
