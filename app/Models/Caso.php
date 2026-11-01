<?php

namespace App\Models;

use App\Enums\EventoCaso;
use App\Enums\GatilhoWorkflow;
use App\Enums\NivelAcesso;
use App\Enums\SituacaoCaso;
use App\Jobs\CriarPastaNoOneDrive;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\ControlaAcesso;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use App\Models\Concerns\VinculaContatos;
use App\Support\Avisos;
use App\Support\Gatilhos;
use App\Support\Importacao;
use Database\Factories\CasoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * Caso: trabalho jurídico antes do processo (revisão 1.1, seção 3; núcleo
 * D-05, D-68 a D-76). Nasce de um atendimento ou direto, continua como caso
 * ou vira processo (D39).
 */
class Caso extends Model
{
    /** @use HasFactory<CasoFactory> */
    use Auditavel, ControlaAcesso, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas, VinculaContatos;

    /**
     * Valores padrão iguais aos do banco, já disponíveis antes de recarregar.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'situacao' => 'aberto',
        'nivel_acesso' => 'publico',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'criado_por',
        'atendimento_id',
        'processo_id',
        'descricao',
        'situacao',
        'area_id',
        'nivel_acesso',
        'equipe_id',
        'regra_rateio_id',
        'convertido_em',
        'convertido_por',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'situacao' => SituacaoCaso::class,
            'nivel_acesso' => NivelAcesso::class,
            'convertido_em' => 'datetime',
        ];
    }

    /**
     * Sem regra de rateio, o administrador é avisado para escolher (D17).
     */
    protected static function booted(): void
    {
        static::creating(fn ($registro) => $registro->criado_por ??= auth()->id());

        // Pasta no OneDrive, pelo worker, depois de gravar (D-58, D-71; D58).
        static::created(function (Caso $caso): void {
            if (! Importacao::emCurso()) {
                CriarPastaNoOneDrive::dispatch('caso', $caso->id)->afterCommit();
            }
        });

        static::created(fn (Caso $caso) => Gatilhos::disparar(GatilhoWorkflow::CasoAberto, [
            'caso_id' => $caso->id,
            'atendimento_id' => $caso->atendimento_id,
            'area_id' => $caso->area_id,
        ]));

        static::created(function (Caso $caso): void {
            if ($caso->regra_rateio_id === null) {
                Avisos::paraAdministradores(
                    'regra_rateio_pendente',
                    'Escolha a regra de rateio do caso',
                    "O caso {$caso->codigo_publico} foi criado sem regra de rateio. Pagamentos e rateios ficam bloqueados até a escolha (D19).",
                    ['caso_id' => $caso->id],
                );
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
     * @return HasMany<Tarefa, $this>
     */
    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class);
    }

    /**
     * @return BelongsTo<Equipe, $this>
     */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    /**
     * @return BelongsTo<RegraRateio, $this>
     */
    public function regraRateio(): BelongsTo
    {
        return $this->belongsTo(RegraRateio::class);
    }

    protected function tabelaDeContatos(): string
    {
        return 'caso_contato';
    }

    /**
     * Convertido em processo. Não é situação: fica no histórico (D40).
     */
    public function foiConvertido(): bool
    {
        return $this->processo_id !== null;
    }

    /**
     * @param  array<string, mixed>|null  $dados
     */
    public function registrarNoHistorico(EventoCaso $evento, string $descricao, ?array $dados = null): CasoLinhaTempo
    {
        return $this->historico()->create([
            'tipo' => $evento,
            'descricao' => $descricao,
            'dados' => $dados,
            'usuario_id' => Auth::id(),
            'ocorrido_em' => now(),
        ]);
    }

    /**
     * @return HasMany<CasoLinhaTempo, $this>
     */
    public function historico(): HasMany
    {
        return $this->hasMany(CasoLinhaTempo::class)->orderBy('ocorrido_em')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function convertidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'convertido_por');
    }

    /**
     * Origem do caso: o atendimento, ou nenhum quando aberto direto (D-69).
     *
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caso_usuario', 'caso_id', 'usuario_id')
            ->withPivot('papel')
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
