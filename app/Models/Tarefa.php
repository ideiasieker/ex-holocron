<?php

namespace App\Models;

use App\Enums\OrigemTarefa;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use Database\Factories\TarefaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * Tarefa (D06; núcleo D-42 a D-54). Mudanças de situação sempre pelo
 * serviço App\Services\Tarefas, que aplica quem pode fazer cada passo.
 */
class Tarefa extends Model
{
    /** @use HasFactory<TarefaFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'descricao',
        'detalhes',
        'data',
        'lista_id',
        'prioridade',
        'situacao',
        'origem',
        'processo_id',
        'atendimento_id',
        'prazo_id',
        'tarefa_anterior_id',
        'criado_por',
        'feita_por',
        'feita_em',
        'concluida_por',
        'concluida_em',
        'cancelada_por',
        'cancelada_em',
        'motivo_cancelamento',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date',
            'prioridade' => PrioridadeTarefa::class,
            'situacao' => SituacaoTarefa::class,
            'origem' => OrigemTarefa::class,
            'feita_em' => 'datetime',
            'concluida_em' => 'datetime',
            'cancelada_em' => 'datetime',
        ];
    }

    /**
     * Vínculo com processo, caso, atendimento ou nenhum: no máximo um (D-42).
     */
    protected static function booted(): void
    {
        static::saving(function (Tarefa $tarefa): void {
            $vinculos = array_filter([$tarefa->processo_id, $tarefa->atendimento_id]);

            if (count($vinculos) > 1) {
                throw new InvalidArgumentException('A tarefa se vincula a um processo ou a um atendimento, não a mais de um (núcleo D-42).');
            }
        });
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['descricao'];
    }

    /**
     * Tarefa de processo ou caso restrito aparece só para quem vê o registro
     * ou é responsável pela tarefa (núcleo D-66).
     *
     * @param  Builder<static>  $query
     */
    public function scopeVisiveisPara(Builder $query, User $usuario): void
    {
        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            return;
        }

        $query->where(fn (Builder $visiveis) => $visiveis
            ->where(fn (Builder $semRestricao) => $semRestricao
                ->where(fn (Builder $processo) => $processo->whereNull('processo_id')->orWhereHas('processo', fn (Builder $p) => $p->visiveisPara($usuario))))
            ->orWhereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id)));
    }

    public function visivelPara(User $usuario): bool
    {
        return static::query()->whereKey($this->id)->visiveisPara($usuario)->exists();
    }

    /**
     * A concluir: pendente ou feita (núcleo D-51).
     *
     * @return list<SituacaoTarefa>
     */
    public static function aConcluir(): array
    {
        return [SituacaoTarefa::Pendente, SituacaoTarefa::Feita];
    }

    public function encerrada(): bool
    {
        return $this->situacao === SituacaoTarefa::Concluida;
    }

    /**
     * Atrasada: pendente com data de vencimento já passada. Não é gravada.
     */
    public function estaAtrasada(): bool
    {
        return $this->situacao === SituacaoTarefa::Pendente
            && $this->data->isBefore(today());
    }

    /**
     * Fundo da tarefa na lista: vencida (pendente com data passada) em vermelho, para hoje em verde.
     */
    public function classeDeFundo(): string
    {
        return match (true) {
            $this->estaAtrasada() => 'border-2 border-transparent bg-superficie',
            $this->situacao === SituacaoTarefa::Pendente && $this->data?->isToday() => 'border-2 border-transparent bg-green-100',
            default => 'border-2 border-transparent hover:bg-areia-clara',
        };
    }

    /**
     * Cor do título: vermelho quando a tarefa está atrasada.
     */
    public function classeDoTitulo(): string
    {
        return $this->estaAtrasada() ? 'text-red-700' : 'text-titulo';
    }

    public function temResponsavel(User $usuario): bool
    {
        return $this->responsaveis()->whereKey($usuario->id)->exists();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tarefa_usuario', 'tarefa_id', 'usuario_id')->withTimestamps();
    }

    /**
     * @return BelongsTo<ListaTarefa, $this>
     */
    public function lista(): BelongsTo
    {
        return $this->belongsTo(ListaTarefa::class, 'lista_id');
    }

    /**
     * @return HasMany<TarefaComentario, $this>
     */
    public function comentarios(): HasMany
    {
        return $this->hasMany(TarefaComentario::class);
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    /**
     * @return BelongsTo<Prazo, $this>
     */
    public function prazo(): BelongsTo
    {
        return $this->belongsTo(Prazo::class);
    }

    /**
     * @return BelongsTo<Tarefa, $this>
     */
    public function tarefaAnterior(): BelongsTo
    {
        return $this->belongsTo(Tarefa::class, 'tarefa_anterior_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function concluidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'concluida_por');
    }
}
