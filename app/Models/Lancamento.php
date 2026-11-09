<?php

namespace App\Models;

use App\Enums\OrigemLancamento;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Database\Factories\LancamentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fato financeiro (modelo 1.0, seção 5.2; núcleo D-112 a D-119). Criar,
 * informar pagamento e pagar pelo serviço App\Services\Financeiro.
 */
class Lancamento extends Model
{
    /** @use HasFactory<LancamentoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tipo',
        'honorario',
        'categoria',
        'descricao',
        'valor',
        'data_competencia',
        'data_vencimento',
        'data_pagamento',
        'situacao',
        'processo_id',
        'area_id',
        'caixa_id',
        'contrato_id',
        'estagiario_id',
        'contato_id',
        'regra_rateio_id',
        'origem',
        'idempotency_key',
        'grupo_parcelamento',
        'valor_pago',
        'meio_pagamento_id',
        'forma_pagamento_id',
        'valor_recebido',
        'parcela',
        'total_parcelas',
        'criado_por',
        'pagamento_informado_por',
        'pagamento_informado_em',
        'pagamento_aprovado_por',
        'pagamento_aprovado_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLancamento::class,
            'situacao' => SituacaoLancamento::class,
            'origem' => OrigemLancamento::class,
            'honorario' => 'boolean',
            'valor' => 'decimal:2',
            'valor_recebido' => 'decimal:2',
            'valor_pago' => 'decimal:2',
            'data_competencia' => 'date',
            'data_vencimento' => 'date',
            'data_pagamento' => 'date',
            'pagamento_informado_em' => 'datetime',
            'pagamento_aprovado_em' => 'datetime',
        ];
    }

    /**
     * Estagiário a quem se refere o salário lançado. Nulo nos demais lançamentos.
     *
     * @return BelongsTo<User, $this>
     */
    public function estagiario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'estagiario_id');
    }

    /**
     * Caixa de origem (N - Novos, CR - Criminal...). Nulo até o administrador atribuir.
     *
     * @return BelongsTo<Caixa, $this>
     */
    public function caixa(): BelongsTo
    {
        return $this->belongsTo(Caixa::class);
    }

    /**
     * Honorário é dividido pelo rateio (D11). Sem regra, fica bloqueado (D19).
     */
    public function exigeRateio(): bool
    {
        return $this->honorario && $this->tipo === TipoLancamento::Receita;
    }

    /**
     * @return HasMany<LancamentoRateio, $this>
     */
    public function rateio(): HasMany
    {
        return $this->hasMany(LancamentoRateio::class);
    }

    /**
     * @return BelongsTo<RegraRateio, $this>
     */
    public function regraRateio(): BelongsTo
    {
        return $this->belongsTo(RegraRateio::class);
    }

    /**
     * @return BelongsTo<MeioPagamento, $this>
     */
    public function meioPagamento(): BelongsTo
    {
        return $this->belongsTo(MeioPagamento::class, 'meio_pagamento_id');
    }

    /**
     * @return BelongsTo<FormaPagamento, $this>
     */
    public function formaPagamento(): BelongsTo
    {
        return $this->belongsTo(FormaPagamento::class, 'forma_pagamento_id');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }
}
