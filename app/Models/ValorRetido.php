<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Honorário retido por bloqueio, pago na liberação (D22; revisão 1.1, seção 5).
 */
class ValorRetido extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'valores_retidos';

    /**
     * @var list<string>
     */
    protected $fillable = ['lancamento_rateio_id', 'usuario_id', 'valor', 'processos_ids', 'liberado_em', 'pago_em'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'processos_ids' => 'array',
            'liberado_em' => 'datetime',
            'pago_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LancamentoRateio, $this>
     */
    public function linhaDoRateio(): BelongsTo
    {
        return $this->belongsTo(LancamentoRateio::class, 'lancamento_rateio_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
