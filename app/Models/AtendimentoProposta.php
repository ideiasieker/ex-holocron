<?php

namespace App\Models;

use App\Enums\TipoHonorario;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Versão da proposta financeira do atendimento (D-83, D-86).
 */
class AtendimentoProposta extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'atendimento_id',
        'versao',
        'tipo_honorario',
        'valor',
        'forma_pagamento',
        'forma_pagamento_id',
        'percentual_exito',
        'condicoes',
        'autor_id',
        'enviada_em',
        'canal_envio',
        'aceita_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo_honorario' => TipoHonorario::class,
            'valor' => 'decimal:2',
            'percentual_exito' => 'decimal:2',
            'enviada_em' => 'datetime',
            'aceita_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    /**
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    /**
     * Forma de pagamento combinada (inicial, parcelamento, êxito, à vista, pro bono).
     *
     * @return BelongsTo<FormaPagamento, $this>
     */
    public function formaPagamento(): BelongsTo
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamento_id');
    }
}
