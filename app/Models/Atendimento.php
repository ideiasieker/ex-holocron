<?php

namespace App\Models;

use App\Enums\ModalidadeAtendimento;
use App\Enums\ResultadoAtendimento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use Database\Factories\AtendimentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Registro do que foi conversado com o contato (núcleo D-77 a D-89).
 * Pode originar um processo na etapa Fazer.
 */
class Atendimento extends Model
{
    /** @use HasFactory<AtendimentoFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'descricao',
        'realizado_em',
        'modalidade',
        'link_meet',
        'link_gravacao',
        'aviso_gravacao_em',
        'area_id',
        'resultado',
        'resultado_detalhe',
        'poderes_procuracao',
        'clausulas_contrato',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'realizado_em' => 'datetime',
            'aviso_gravacao_em' => 'datetime',
            'modalidade' => ModalidadeAtendimento::class,
            'resultado' => ResultadoAtendimento::class,
        ];
    }

    /**
     * Processo aberto a partir deste atendimento (processos.atendimento_id).
     *
     * @return HasOne<Processo, $this>
     */
    public function processo(): HasOne
    {
        return $this->hasOne(Processo::class, 'atendimento_id');
    }

    /**
     * Evento da Agenda que criou este atendimento (data e hora marcadas).
     *
     * @return HasOne<Evento, $this>
     */
    public function evento(): HasOne
    {
        return $this->hasOne(Evento::class, 'atendimento_id');
    }

    /**
     * Data que representa o atendimento na lista: a da realização, se houver; senão a marcada no evento; senão a de cadastro.
     */
    public function dataDeReferencia(): ?Carbon
    {
        return $this->realizado_em ?? $this->evento?->inicio ?? $this->created_at;
    }

    public function estaConvertido(): bool
    {
        return $this->processo()->exists();
    }

    /**
     * @return HasMany<Processo, $this>
     */
    public function processos(): HasMany
    {
        return $this->hasMany(Processo::class, 'atendimento_id');
    }

    /**
     * @return HasMany<Contrato, $this>
     */
    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class, 'atendimento_id');
    }

    /**
     * Só os que ainda não viraram processo.
     *
     * @param  Builder<Atendimento>  $consulta
     */
    public function scopeNaoConvertidos(Builder $consulta): void
    {
        $consulta->whereDoesntHave('processo');
    }

    /**
     * @return BelongsToMany<Contato, $this>
     */
    public function contatos(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, 'atendimento_contato')
            ->withPivot('principal')
            ->withTimestamps();
    }

    /**
     * Contato principal para comunicações (D-78).
     */
    public function contatoPrincipal(): ?Contato
    {
        return $this->contatos()->wherePivot('principal', true)->first();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'atendimento_usuario', 'atendimento_id', 'usuario_id')->withTimestamps();
    }

    /**
     * @return HasMany<AtendimentoProposta, $this>
     */
    public function propostas(): HasMany
    {
        return $this->hasMany(AtendimentoProposta::class)->orderBy('versao');
    }

    /**
     * Proposta aceita, se houver. Só uma por atendimento (D-86, D-87).
     */
    public function propostaAceita(): ?AtendimentoProposta
    {
        return $this->propostas->first(fn (AtendimentoProposta $proposta): bool => $proposta->aceita_em !== null);
    }

    public function ultimaProposta(): ?AtendimentoProposta
    {
        return $this->propostas->sortByDesc('versao')->first();
    }

    /**
     * Virtual e sem o link da gravação (D-79, D-80).
     */
    public function gravacaoPendente(): bool
    {
        return $this->modalidade === ModalidadeAtendimento::Virtual && blank($this->link_gravacao);
    }

    /**
     * @return HasMany<AtendimentoDocumento, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(AtendimentoDocumento::class)->orderBy('id');
    }

    /**
     * @return HasMany<AtendimentoRegistro, $this>
     */
    public function registros(): HasMany
    {
        return $this->hasMany(AtendimentoRegistro::class)->latest('id');
    }

    /**
     * @return HasMany<Tarefa, $this>
     */
    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class);
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['descricao'];
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
