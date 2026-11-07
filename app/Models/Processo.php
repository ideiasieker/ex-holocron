<?php

namespace App\Models;

use App\Enums\EtapaProcesso;
use App\Enums\FontePublicacao;
use App\Enums\GatilhoWorkflow;
use App\Enums\InstanciaProcesso;
use App\Enums\NivelAcesso;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoProcesso;
use App\Exceptions\NumeroCnjInvalidoException;
use App\Jobs\CriarPastaNoOneDrive;
use App\Jobs\SincronizarProcessoDataJud;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\ControlaAcesso;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use App\Models\Concerns\VinculaContatos;
use App\Services\Publicacoes;
use App\Support\Avisos;
use App\Support\Gatilhos;
use App\Support\Importacao;
use App\Support\NumeroCnj;
use Database\Factories\ProcessoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Processo judicial ou extrajudicial (modelo de dados 1.0 e revisão 1.1;
 * núcleo D-55 a D-67). Pode nascer direto ou de um caso (D39).
 */
class Processo extends Model
{
    /** @use HasFactory<ProcessoFactory> */
    use Auditavel, ControlaAcesso, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas, VinculaContatos;

    /**
     * Valores padrão iguais aos do banco, já disponíveis antes de recarregar.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipo' => 'judicial',
        'situacao' => 'ativo',
        'segredo_justica' => false,
        'nivel_acesso' => 'publico',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'criado_por',
        'atendimento_id',
        'percentual_exito',
        'valor_executado',
        'mandado_pagamento_em',
        'tipo',
        'numero_cnj',
        'titulo',
        'convertido_em',
        'convertido_por',
        'numero_externo',
        'tribunal',
        'orgao_julgador',
        'instancia',
        'classe_id',
        'area_id',
        'tipo_acao',
        'assunto',
        'objeto',
        'valor_causa',
        'valor_condenacao',
        'situacao',
        'etapa',
        'motivo_conclusao',
        'fase',
        'segredo_justica',
        'data_distribuicao',
        'nivel_acesso',
        'equipe_id',
        'regra_rateio_id',
        'codigo_pasta',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoProcesso::class,
            'instancia' => InstanciaProcesso::class,
            'situacao' => SituacaoProcesso::class,
            'etapa' => EtapaProcesso::class,
            'percentual_exito' => 'decimal:2',
            'valor_executado' => 'decimal:2',
            'mandado_pagamento_em' => 'date',
            'nivel_acesso' => NivelAcesso::class,
            'valor_causa' => 'decimal:2',
            'valor_condenacao' => 'decimal:2',
            'segredo_justica' => 'boolean',
            'data_distribuicao' => 'date',
        ];
    }

    /**
     * Processo judicial só é salvo com número CNJ válido (D09, D-55).
     */
    protected static function booted(): void
    {
        static::creating(fn ($registro) => $registro->criado_por ??= auth()->id());

        static::saving(function (Processo $processo): void {
            $processo->tipo ??= TipoProcesso::Judicial;

            if ($processo->tipo === TipoProcesso::Judicial && ! NumeroCnj::valido($processo->numero_cnj) && ! $processo->aguardaNumeroCnj()) {
                throw NumeroCnjInvalidoException::para($processo->numero_cnj);
            }
        });

        // Publicações que chegaram antes do cadastro, com o mesmo número, são vinculadas sozinhas.
        static::saved(function (Processo $processo): void {
            if ($processo->numero_cnj !== null && ($processo->wasRecentlyCreated || $processo->wasChanged('numero_cnj'))) {
                app(Publicacoes::class)->vincularPendentes($processo);
            }
        });

        // Processo encerrado (etapa Concluído, status "Encerrados") deixa de ser consultado no DataJud.
        static::saved(function (Processo $processo): void {
            if ($processo->etapa === EtapaProcesso::Concluido && ($processo->wasRecentlyCreated || $processo->wasChanged('etapa'))) {
                ProcessoMonitorado::query()->where('processo_id', $processo->id)->update(['ativo' => false, 'proxima_consulta_em' => null]);
            }
        });

        // Todo processo judicial com CNJ válido entra no monitoramento DataJud (andamentos e publicações).
        static::saved(function (Processo $processo): void {
            if ($processo->tipo === TipoProcesso::Judicial && $processo->numero_cnj !== null) {
                ProcessoMonitorado::withTrashed()->firstOrCreate(
                    ['processo_id' => $processo->id],
                    ['fonte' => FontePublicacao::Datajud, 'ativo' => true],
                );

                if ($processo->wasRecentlyCreated || $processo->wasChanged('numero_cnj')) {
                    SincronizarProcessoDataJud::dispatch($processo->id);
                }
            }
        });

        // Sem regra de rateio, o administrador é avisado para escolher (D17, D18).
        // Pasta no OneDrive, pelo worker, depois de gravar (D-58, D-71; D58).
        static::created(function (Processo $processo): void {
            if (! Importacao::emCurso()) {
                CriarPastaNoOneDrive::dispatch('processo', $processo->id)->afterCommit();
            }
        });

        static::created(fn (Processo $processo) => Gatilhos::disparar(GatilhoWorkflow::ProcessoCriado, [
            'processo_id' => $processo->id,
            'area_id' => $processo->area_id,
            'tipo' => $processo->tipo?->value,
        ]));

        static::created(function (Processo $processo): void {
            if ($processo->regra_rateio_id === null) {
                Avisos::paraAdministradores(
                    'regra_rateio_pendente',
                    'Escolha a regra de rateio do processo',
                    'O processo '.($processo->numeroCnjFormatado() ?? $processo->codigo_publico).' foi criado sem regra de rateio. Pagamentos e rateios ficam bloqueados até a escolha (D19).',
                    ['processo_id' => $processo->id],
                );
            }
        });
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['tipo_acao'];
    }

    protected function tabelaDeContatos(): string
    {
        return 'processo_contato';
    }

    /**
     * Número guardado só com dígitos; a máscara é aplicada na exibição.
     */
    protected function numeroCnj(): Attribute
    {
        return Attribute::set(function (?string $valor): ?string {
            $digitos = preg_replace('/\D/', '', (string) $valor);

            return $digitos === '' ? null : $digitos;
        });
    }

    /**
     * Recurso autuado em apartado que chegou do Astrea sem número CNJ próprio:
     * fica com o número do Astrea em numero_externo até o CNJ real ser conhecido (Resolução CNJ 65/2008).
     */
    public function aguardaNumeroCnj(): bool
    {
        return $this->tipo === TipoProcesso::Judicial && blank($this->numero_cnj) && filled($this->numero_externo);
    }

    /**
     * Caso é o processo na etapa Fazer; nas demais etapas é Processo (etapa 14).
     */
    public function rotuloNatureza(): string
    {
        return $this->etapa === EtapaProcesso::Fazer ? 'Caso' : 'Processo';
    }

    public function numeroCnjFormatado(): ?string
    {
        return NumeroCnj::formatar($this->numero_cnj);
    }

    /**
     * Atendimento que originou o processo (conversão direta).
     *
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimentoOrigem(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class, 'atendimento_id');
    }

    /**
     * @return BelongsToMany<Contato, $this>
     */
    public function contatos(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, $this->tabelaDeContatos())
            ->withPivot(['id', 'qualificacao_id', 'principal', 'veio_da_consulta_publica'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    /**
     * @return HasMany<ProcessoLinhaTempo, $this>
     */
    public function linhaDoTempo(): HasMany
    {
        return $this->hasMany(ProcessoLinhaTempo::class)->orderByDesc('ocorrido_em')->orderByDesc('id');
    }

    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'processo_usuario', 'processo_id', 'usuario_id')
            ->withPivot('papel')
            ->withTimestamps();
    }

    /**
     * @return HasMany<AdvogadoVinculado, $this>
     */
    public function advogados(): HasMany
    {
        return $this->hasMany(AdvogadoVinculado::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<ClasseProcessual, $this>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(ClasseProcessual::class, 'classe_id');
    }

    /**
     * @return BelongsTo<Equipe, $this>
     */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    /**
     * Usuários que marcaram o processo como importante (núcleo D-31).
     *
     * @return BelongsToMany<User, $this>
     */
    public function marcadoComoImportantePor(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'processo_importante', 'processo_id', 'usuario_id')->withTimestamps();
    }

    /**
     * Usuários que favoritaram o processo.
     *
     * @return BelongsToMany<User, $this>
     */
    public function favoritadoPor(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'processo_favorito', 'processo_id', 'usuario_id')->withTimestamps();
    }

    /**
     * @return HasMany<Andamento, $this>
     */
    public function andamentos(): HasMany
    {
        return $this->hasMany(Andamento::class)->orderByDesc('data')->orderByDesc('id');
    }

    /**
     * @return HasMany<Publicacao, $this>
     */
    public function publicacoes(): HasMany
    {
        return $this->hasMany(Publicacao::class);
    }

    /**
     * @return HasMany<Tarefa, $this>
     */
    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class);
    }

    /**
     * @return HasMany<Prazo, $this>
     */
    public function prazos(): HasMany
    {
        return $this->hasMany(Prazo::class);
    }

    /**
     * @return HasMany<Audiencia, $this>
     */
    public function audiencias(): HasMany
    {
        return $this->hasMany(Audiencia::class);
    }

    /**
     * Recursos, desdobramentos e apensos deste processo.
     *
     * @return HasMany<ProcessoVinculo, $this>
     */
    public function vinculados(): HasMany
    {
        return $this->hasMany(ProcessoVinculo::class, 'processo_principal_id');
    }

    /**
     * Ligação com o processo de origem, quando este é recurso,
     * desdobramento ou apenso. No máximo uma.
     *
     * @return HasOne<ProcessoVinculo, $this>
     */
    public function vinculoDeOrigem(): HasOne
    {
        return $this->hasOne(ProcessoVinculo::class, 'processo_id');
    }

    /**
     * @return BelongsTo<RegraRateio, $this>
     */
    public function regraRateio(): BelongsTo
    {
        return $this->belongsTo(RegraRateio::class);
    }

    /**
     * @return HasOne<ProcessoMonitorado, $this>
     */
    public function monitoramento(): HasOne
    {
        return $this->hasOne(ProcessoMonitorado::class);
    }
}
