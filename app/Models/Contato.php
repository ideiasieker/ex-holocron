<?php

namespace App\Models;

use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Database\Factories\ContatoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pessoa ou empresa com relacionamento com o escritório (D37). Cliente é o
 * perfil do contato.
 */
class Contato extends Model
{
    /** @use HasFactory<ContatoFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao, TemCodigoPublico;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tipo_pessoa',
        'perfil',
        'nome',
        'nome_fantasia',
        'cpf_cnpj',
        'tratamento_id',
        'email',
        'telefone',
        'whatsapp',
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
            'data_obito' => 'date',
            'ativo' => 'boolean',
        ];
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
     * Pessoas de contato desta empresa (D-99).
     *
     * @return HasMany<Contato, $this>
     */
    public function pessoasDeContato(): HasMany
    {
        return $this->hasMany(Contato::class, 'pessoa_juridica_id');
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
}
