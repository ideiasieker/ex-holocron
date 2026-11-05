<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Retenção percentual sobre as receitas de todos os caixas (exceto salários, se marcado).
 * O valor retido é transferido automaticamente para o caixa de destino, já aprovado.
 */
class RegraRetencao extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'regras_retencao';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'percentual', 'excluir_salarios', 'caixa_destino_id', 'vigencia_inicio', 'vigencia_fim', 'ativo', 'criado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percentual' => 'decimal:2',
            'excluir_salarios' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fim' => 'date',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Caixa, $this>
     */
    public function caixaDestino(): BelongsTo
    {
        return $this->belongsTo(Caixa::class, 'caixa_destino_id');
    }
}
