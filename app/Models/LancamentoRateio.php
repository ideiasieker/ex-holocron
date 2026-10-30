<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\SituacaoRateio;
use App\Enums\TipoBeneficiario;
use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Resultado do rateio congelado no lançamento (D07; revisão 1.1, seção 4).
 * Beneficiário, percentual e valor nunca mudam; só a situação avança
 * (previsto, retido, liberado, pago). Cada beneficiário vê só a própria
 * linha (especificação 7.2).
 */
class LancamentoRateio extends Model
{
    use Auditavel;

    protected $table = 'lancamento_rateio';

    /**
     * @var list<string>
     */
    public const CAMPOS_CONGELADOS = ['lancamento_id', 'regra_rateio_id', 'beneficiario_tipo', 'beneficiario_id', 'percentual_aplicado', 'valor_aplicado', 'congelado_em'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lancamento_id',
        'regra_rateio_id',
        'beneficiario_tipo',
        'beneficiario_id',
        'percentual_aplicado',
        'valor_aplicado',
        'situacao',
        'congelado_em',
        'pago_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'beneficiario_tipo' => TipoBeneficiario::class,
            'situacao' => SituacaoRateio::class,
            'percentual_aplicado' => 'decimal:2',
            'valor_aplicado' => 'decimal:2',
            'congelado_em' => 'datetime',
            'pago_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (LancamentoRateio $linha): void {
            if ($linha->isDirty(self::CAMPOS_CONGELADOS)) {
                throw new LogicException('O rateio é congelado no lançamento: beneficiário, percentual e valor não mudam (D07).');
            }
        });

        static::deleting(fn (): never => throw new LogicException('O rateio congelado não pode ser excluído (D07).'));
    }

    /**
     * Eixo registro (D35): cada beneficiário vê a própria linha;
     * Administrador, Advogado Principal e Financeiro veem todas (D51).
     */
    public function visivelPara(User $usuario): bool
    {
        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal, Perfil::Financeiro], true)) {
            return true;
        }

        return $this->beneficiario_tipo === TipoBeneficiario::Usuario && $this->beneficiario_id === $usuario->id;
    }

    /**
     * @return BelongsTo<Lancamento, $this>
     */
    public function lancamento(): BelongsTo
    {
        return $this->belongsTo(Lancamento::class);
    }

    /**
     * @return HasOne<ValorRetido, $this>
     */
    public function valorRetido(): HasOne
    {
        return $this->hasOne(ValorRetido::class);
    }
}
