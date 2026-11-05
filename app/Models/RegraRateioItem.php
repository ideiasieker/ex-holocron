<?php

namespace App\Models;

use App\Enums\TipoBeneficiario;
use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Participação de um beneficiário (usuário ou contato) na regra (D11).
 */
class RegraRateioItem extends Model
{
    use Auditavel;

    protected $table = 'regras_rateio_itens';

    /**
     * @var list<string>
     */
    protected $fillable = ['regra_rateio_id', 'beneficiario_tipo', 'beneficiario_id', 'percentual', 'papel', 'piso_mensal', 'caixa_piso_id'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'beneficiario_tipo' => TipoBeneficiario::class,
            'piso_mensal' => 'decimal:2',
            'percentual' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<RegraRateio, $this>
     */
    public function regra(): BelongsTo
    {
        return $this->belongsTo(RegraRateio::class, 'regra_rateio_id');
    }
}
