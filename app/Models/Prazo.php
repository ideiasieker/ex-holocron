<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\SituacaoPrazo;
use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use Database\Factories\PrazoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;

/**
 * Prazo: versão atual num registro único, com histórico imutável de todas as
 * versões (D08; especificação 7.4). Um único responsável, obrigatório.
 * Criar e recalcular sempre pelo serviço App\Services\Prazos.
 */
class Prazo extends Model
{
    /** @use HasFactory<PrazoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'publicacao_id',
        'andamento_id',
        'processo_id',
        'descricao',
        'tipo',
        'data_inicio',
        'dias',
        'tipo_contagem',
        'data_fim',
        'estado_id',
        'responsavel_id',
        'versao',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoPrazo::class,
            'tipo_contagem' => TipoContagem::class,
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'dias' => 'integer',
            'versao' => 'integer',
        ];
    }

    /**
     * Campos que só mudam com nova versão (D08).
     *
     * @var list<string>
     */
    public const CAMPOS_VERSIONADOS = ['data_inicio', 'dias', 'tipo_contagem', 'data_fim', 'responsavel_id'];

    /**
     * Nunca sobrescreve: mudar data ou responsável sem nova versão é recusado.
     */
    protected static function booted(): void
    {
        // Todo prazo nasce Aberto, se outro estado não for informado.
        static::creating(function (Prazo $prazo): void {
            $prazo->estado_id ??= EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id;
        });

        static::updating(function (Prazo $prazo): void {
            if ($prazo->isDirty(self::CAMPOS_VERSIONADOS) && ! $prazo->isDirty('versao')) {
                throw new LogicException('Prazo não é sobrescrito: use App\Services\Prazos::recalcular(), que grava nova versão (D08).');
            }
        });
    }

    /**
     * Prazo de processo restrito aparece só para quem vê o processo ou é o
     * responsável (núcleo D-66).
     *
     * @param  Builder<static>  $query
     */
    public function scopeVisiveisPara(Builder $query, User $usuario): void
    {
        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            return;
        }

        $query->where(fn (Builder $visiveis) => $visiveis
            ->whereHas('processo', fn (Builder $processo) => $processo->visiveisPara($usuario))
            ->orWhere('responsavel_id', $usuario->id)
            ->orWhereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id)));
    }

    public function visivelPara(User $usuario): bool
    {
        return static::query()->whereKey($this->id)->visiveisPara($usuario)->exists();
    }

    /**
     * Aberto e com a data final já passada.
     */
    public function estaAtrasado(): bool
    {
        return $this->estaEm(SituacaoPrazo::Aberto) && $this->data_fim->isBefore(today());
    }

    /**
     * @return HasMany<PrazoHistorico, $this>
     */
    public function historico(): HasMany
    {
        return $this->hasMany(PrazoHistorico::class)->orderBy('versao');
    }

    /**
     * @return MorphMany<SolicitacaoRemarcacao, $this>
     */
    public function solicitacoes(): MorphMany
    {
        return $this->morphMany(SolicitacaoRemarcacao::class, 'referencia');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<EstadoPrazo, $this>
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPrazo::class, 'estado_id');
    }

    /**
     * O prazo está num dos estados do sistema (aberto, cumprido etc.)?
     */
    public function estaEm(SituacaoPrazo $situacao): bool
    {
        return $this->estado?->codigo === $situacao;
    }

    /**
     * Prazo processual vindo de andamento do processo (D42).
     *
     * @return BelongsTo<Andamento, $this>
     */
    public function andamento(): BelongsTo
    {
        return $this->belongsTo(Andamento::class);
    }

    /**
     * @return BelongsTo<Publicacao, $this>
     */
    public function publicacao(): BelongsTo
    {
        return $this->belongsTo(Publicacao::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'prazo_responsaveis', 'prazo_id', 'user_id')->withTimestamps();
    }
}
