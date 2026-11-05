<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transferência entre caixas. Só entra nos saldos quando aprovada pelo administrador.
 */
class TransferenciaCaixa extends Model
{
    use Auditavel, RegistraExclusao, TemCodigoPublico;

    public const PENDENTE = 'pendente';

    public const APROVADA = 'aprovada';

    public const RECUSADA = 'recusada';

    protected $table = 'transferencias_caixa';

    /**
     * @var list<string>
     */
    protected $fillable = ['caixa_origem_id', 'caixa_destino_id', 'valor', 'data', 'descricao', 'situacao', 'solicitado_por', 'decidido_por', 'decidido_em', 'lancamento_retencao_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data' => 'date',
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Caixa, $this>
     */
    public function origem(): BelongsTo
    {
        return $this->belongsTo(Caixa::class, 'caixa_origem_id');
    }

    /**
     * @return BelongsTo<Caixa, $this>
     */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(Caixa::class, 'caixa_destino_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }
}
