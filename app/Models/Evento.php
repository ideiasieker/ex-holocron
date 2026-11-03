<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\SituacaoEvento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use InvalidArgumentException;

/**
 * Evento da Agenda: reunião ou compromisso (núcleo D-33, D-77). Pode existir
 * sem vínculo; com vínculo, é um processo, um caso ou um atendimento.
 */
class Evento extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['situacao' => 'agendado', 'dia_inteiro' => false];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'titulo',
        'descricao',
        'inicio',
        'fim',
        'dia_inteiro',
        'local',
        'link_meet',
        'situacao',
        'motivo_cancelamento',
        'contato_id',
        'processo_id',
        'caso_id',
        'atendimento_id',
        'criado_por',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'dia_inteiro' => 'boolean',
            'situacao' => SituacaoEvento::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Evento $evento): void {
            if (count(array_filter([$evento->processo_id, $evento->caso_id, $evento->atendimento_id])) > 1) {
                throw new InvalidArgumentException('O evento se vincula a um processo, um caso ou um atendimento, não a mais de um.');
            }
        });
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['titulo'];
    }

    /**
     * Evento de processo ou caso restrito aparece só para quem vê o registro
     * ou é responsável pelo evento (núcleo D-66).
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
                ->where(fn (Builder $processo) => $processo->whereNull('processo_id')->orWhereHas('processo', fn (Builder $p) => $p->visiveisPara($usuario)))
                ->where(fn (Builder $caso) => $caso->whereNull('caso_id')->orWhereHas('caso', fn (Builder $c) => $c->visiveisPara($usuario))))
            ->orWhereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id)));
    }

    public function visivelPara(User $usuario): bool
    {
        return static::query()->whereKey($this->id)->visiveisPara($usuario)->exists();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'evento_usuario', 'evento_id', 'usuario_id')->withTimestamps();
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Caso, $this>
     */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class);
    }

    /**
     * @return BelongsTo<Atendimento, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }
}
