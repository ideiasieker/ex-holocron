<?php

namespace App\Models;

use App\Enums\GatilhoWorkflow;
use App\Enums\ModalidadeAudiencia;
use App\Enums\Perfil;
use App\Enums\SituacaoAudiencia;
use App\Enums\TipoAudiencia;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use App\Support\Gatilhos;
use Database\Factories\AudienciaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use InvalidArgumentException;

/**
 * Audiência: entidade própria, vinculada a processo ou caso (modelo 1.0,
 * seção 4.2; núcleo D-11, D-35, D-86a). Remarcação só por Administrador ou
 * Advogado Principal, a partir de solicitação (D-85a).
 */
class Audiencia extends Model
{
    /** @use HasFactory<AudienciaFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * Campos que só mudam por remarcação aprovada (núcleo D-85a).
     *
     * @var list<string>
     */
    public const CAMPOS_REMARCAVEIS = ['data_hora', 'local', 'link', 'modalidade'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'processo_id',
        'caso_id',
        'tipo',
        'data_hora',
        'modalidade',
        'local',
        'link',
        'orgao',
        'situacao',
        'resultado',
        'observacoes',
        'serie',
        'audiencia_anterior_id',
        'criado_por',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAudiencia::class,
            'modalidade' => ModalidadeAudiencia::class,
            'situacao' => SituacaoAudiencia::class,
            'data_hora' => 'datetime',
        ];
    }

    /**
     * Sempre vinculada a um processo ou a um caso, não aos dois.
     */
    protected static function booted(): void
    {
        static::created(fn (Audiencia $audiencia) => Gatilhos::disparar(GatilhoWorkflow::AudienciaDesignada, [
            'audiencia_id' => $audiencia->id,
            'processo_id' => $audiencia->processo_id,
            'caso_id' => $audiencia->caso_id,
            'tipo' => $audiencia->tipo?->value,
        ]));

        static::saving(function (Audiencia $audiencia): void {
            if (($audiencia->processo_id === null) === ($audiencia->caso_id === null)) {
                throw new InvalidArgumentException('A audiência se vincula a um processo ou a um caso (só um dos dois).');
            }
        });
    }

    /**
     * Audiência de processo ou caso restrito aparece só para quem vê o
     * registro ou é responsável por ela (núcleo D-66).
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
     * Audiência que veio desta, quando foi redesignada.
     *
     * @return HasOne<Audiencia, $this>
     */
    public function audienciaSeguinte(): HasOne
    {
        return $this->hasOne(Audiencia::class, 'audiencia_anterior_id');
    }

    /**
     * @return MorphMany<SolicitacaoRemarcacao, $this>
     */
    public function solicitacoes(): MorphMany
    {
        return $this->morphMany(SolicitacaoRemarcacao::class, 'referencia');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'audiencia_usuario', 'audiencia_id', 'usuario_id')->withTimestamps();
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
     * @return BelongsTo<Audiencia, $this>
     */
    public function audienciaAnterior(): BelongsTo
    {
        return $this->belongsTo(Audiencia::class, 'audiencia_anterior_id');
    }
}
