<?php

namespace App\Models;

use App\Enums\SituacaoDocumentoSolicitado;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento pedido ao cliente no atendimento (especificação 8.1).
 */
class AtendimentoDocumento extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['atendimento_id', 'nome', 'situacao'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['situacao' => SituacaoDocumentoSolicitado::class];
    }

    /**
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }
}
