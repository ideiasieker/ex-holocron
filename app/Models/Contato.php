<?php

namespace App\Models;

use App\Enums\EstadoCivil;
use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoChavePix;
use App\Enums\TipoPessoa;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use App\Support\CpfCnpj;
use App\Support\NomeProprio;
use Database\Factories\ContatoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Pessoa ou empresa com relacionamento com o escritório (D37). Cliente é o
 * perfil do contato.
 */
class Contato extends Model
{
    /** @use HasFactory<ContatoFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tipo_pessoa',
        'perfil',
        'nome',
        'apelido',
        'sites_redes',
        'conta_tipo',
        'local_obito',
        'cartorio_obito',
        'livro_obito',
        'pagina_obito',
        'termo_obito',
        'testamento',
        'bens_inventariar',
        'descricao_bens',
        'inventariante_nome',
        'inventariante_contato',
        'herdeiros',
        'inscricao_estadual',
        'inscricao_municipal',
        'optante_simples',
        'cargo',
        'nome_fantasia',
        'cpf_cnpj',
        'tratamento_id',
        'origem',
        'indicado_por_id',
        'responsavel_id',
        'pessoa_juridica_id',
        'codigo_pasta',
        'atividade_economica',
        'data_obito',
        'responsavel_espolio_id',
        'observacoes',
        'ativo',
        // Documentação (especificação 8.1).
        'rg',
        'rg_orgao_emissor',
        'ctps',
        'pis',
        'titulo_eleitor',
        'cnh',
        'passaporte',
        'certificado_reservista',
        // Informações complementares (especificação 8.1).
        'data_nascimento',
        'profissao',
        'estado_civil',
        'nome_mae',
        'nome_pai',
        'naturalidade',
        'nacionalidade',
        'banco',
        'agencia',
        'conta',
        'tipo_chave_pix',
        'chave_pix',
        'falecido',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo_pessoa' => TipoPessoa::class,
            'perfil' => PerfilContato::class,
            'origem' => OrigemContato::class,
            'estado_civil' => EstadoCivil::class,
            'tipo_chave_pix' => TipoChavePix::class,
            'data_obito' => 'date',
            'data_nascimento' => 'date',
            'ativo' => 'boolean',
            'falecido' => 'boolean',
            'sites_redes' => 'array',
            'herdeiros' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Nome normalizado ao salvar (especificação 8.7). Data de óbito marca o falecimento (D-98).
        static::saving(function (Contato $contato): void {
            // Pessoa jurídica fica como digitada (D53).
            $contato->nome = NomeProprio::normalizar($contato->nome, $contato->tipo_pessoa);

            if ($contato->data_obito !== null) {
                $contato->falecido = true;
            }
        });

        // A coluna pessoa_juridica_id é a empresa principal: quando muda por fora do
        // cadastro (importação, código antigo), a ligação de empresas acompanha.
        static::saved(function (Contato $contato): void {
            $mudou = $contato->wasRecentlyCreated || $contato->wasChanged('pessoa_juridica_id');

            if (! $mudou || $contato->pessoa_juridica_id === null) {
                return;
            }

            $empresa = (int) $contato->pessoa_juridica_id;
            $contato->empresas()->syncWithoutDetaching([$empresa => ['principal' => true]]);
            DB::table('contato_empresa')->where('contato_id', $contato->id)->update(['principal' => false]);
            DB::table('contato_empresa')->where('contato_id', $contato->id)->where('empresa_id', $empresa)->update(['principal' => true]);
        });
    }

    /**
     * @return HasMany<ContatoTelefone, $this>
     */
    public function telefones(): HasMany
    {
        return $this->hasMany(ContatoTelefone::class)->orderByDesc('principal')->orderBy('id');
    }

    /**
     * @return HasMany<ContatoEmail, $this>
     */
    public function emails(): HasMany
    {
        return $this->hasMany(ContatoEmail::class)->orderByDesc('principal')->orderBy('id');
    }

    /**
     * @return HasMany<ContatoEndereco, $this>
     */
    public function enderecos(): HasMany
    {
        return $this->hasMany(ContatoEndereco::class)->orderByDesc('principal')->orderBy('id');
    }

    /**
     * E-mail principal, usado nas comunicações (D-78).
     */
    public function emailPrincipal(): ?string
    {
        return $this->emails->first()?->email;
    }

    public function telefonePrincipal(): ?ContatoTelefone
    {
        return $this->telefones->first();
    }

    /**
     * @return BelongsToMany<Atendimento, $this>
     */
    public function atendimentos(): BelongsToMany
    {
        return $this->belongsToMany(Atendimento::class, 'atendimento_contato')->withTimestamps();
    }

    /**
     * @return BelongsToMany<Processo, $this>
     */
    public function processos(): BelongsToMany
    {
        return $this->belongsToMany(Processo::class, 'processo_contato')
            ->withPivot(['qualificacao_id', 'principal'])
            ->withTimestamps();
    }

    public function cpfCnpjFormatado(): ?string
    {
        return CpfCnpj::formatar($this->cpf_cnpj);
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome', 'nome_fantasia'];
    }

    /**
     * CPF ou CNPJ guardado só com dígitos (modelo de dados 1.0, seção 2.3).
     */
    protected function cpfCnpj(): Attribute
    {
        return Attribute::set(function (?string $valor): ?string {
            $digitos = preg_replace('/\D/', '', (string) $valor);

            return $digitos === '' ? null : $digitos;
        });
    }

    public function eCliente(): bool
    {
        return $this->perfil === PerfilContato::Cliente;
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    public function indicadoPor(): BelongsTo
    {
        return $this->belongsTo(Contato::class, 'indicado_por_id');
    }

    /**
     * @return BelongsTo<Tratamento, $this>
     */
    public function tratamento(): BelongsTo
    {
        return $this->belongsTo(Tratamento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    /**
     * Responsáveis do contato no escritório, em lista (etapa 23).
     *
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'contato_responsaveis', 'contato_id', 'user_id')->withTimestamps();
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }

    /**
     * Empresa da qual esta pessoa é contato (D-99).
     *
     * @return BelongsTo<Contato, $this>
     */
    public function pessoaJuridica(): BelongsTo
    {
        return $this->belongsTo(Contato::class, 'pessoa_juridica_id');
    }

    /**
     * Empresas em que esta pessoa está marcada. A principal vem primeiro.
     *
     * @return BelongsToMany<Contato, $this>
     */
    public function empresas(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, 'contato_empresa', 'contato_id', 'empresa_id')
            ->withPivot('principal')
            ->withTimestamps()
            ->orderByPivot('principal', 'desc')
            ->orderBy('contatos.nome');
    }

    /**
     * Pessoas marcadas nesta empresa (D-99).
     *
     * @return BelongsToMany<Contato, $this>
     */
    public function pessoasDeContato(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, 'contato_empresa', 'empresa_id', 'contato_id')
            ->withPivot('principal')
            ->withTimestamps();
    }

    /**
     * Responsável pelo espólio do contato falecido (D-98, D-100).
     *
     * @return BelongsTo<Contato, $this>
     */
    public function responsavelEspolio(): BelongsTo
    {
        return $this->belongsTo(Contato::class, 'responsavel_espolio_id');
    }

    /**
     * Busca de processo ou caso pelo cliente: pelo nome (como em todo o sistema) ou pela pasta do cliente.
     *
     * @param  Builder<Contato>  $consulta
     */
    public function scopePesquisarNomeOuPasta(Builder $consulta, string $termo): void
    {
        $consulta->where(function (Builder $busca) use ($termo): void {
            $busca->pesquisar($termo)
                ->orWhere('codigo_pasta', 'like', '%'.addcslashes(trim($termo), '%_\\').'%');
        });
    }
}
