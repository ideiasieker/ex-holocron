<?php

namespace App\Models;

use App\Enums\MotivoBloqueio;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Uma pendência (tarefa ou prazo em atraso) que retém os honorários do
 * usuário naquele processo ou caso até a liberação manual (D20, D46;
 * revisão 1.1, seção 5). Honorários de outros processos seguem normais.
 * Salário não entra nesta regra (D21).
 */
class BloqueioHonorario extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'bloqueios_honorario';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'usuario_id',
        'motivo',
        'referencia_type',
        'referencia_id',
        'processo_id',
        'caso_id',
        'pendencia_ativa',
        'liberado_em',
        'liberado_por',
        'observacao_liberacao',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'motivo' => MotivoBloqueio::class,
            'liberado_em' => 'datetime',
        ];
    }

    /**
     * @param  Builder<BloqueioHonorario>  $consulta
     */
    public function scopeAtivos(Builder $consulta): void
    {
        $consulta->whereNull('liberado_em');
    }

    /**
     * Bloqueios ativos do usuário que alcançam o processo ou o caso (D46).
     *
     * @param  Builder<BloqueioHonorario>  $consulta
     */
    public function scopeQueAlcancam(Builder $consulta, int $usuarioId, ?int $processoId, ?int $casoId): void
    {
        $consulta->ativos()
            ->where('usuario_id', $usuarioId)
            ->where(function (Builder $vinculo) use ($processoId, $casoId): void {
                $vinculo->whereRaw('0 = 1');

                if ($processoId !== null) {
                    $vinculo->orWhere('processo_id', $processoId);
                }

                if ($casoId !== null) {
                    $vinculo->orWhere('caso_id', $casoId);
                }
            });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }
}
