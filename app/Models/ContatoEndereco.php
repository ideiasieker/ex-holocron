<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Endereço do contato, com CEP só em dígitos (especificação 8.1 e 8.7).
 */
class ContatoEndereco extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['contato_id', 'tipo_endereco_id', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf', 'descricao', 'principal'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['principal' => 'boolean'];
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    protected function cep(): Attribute
    {
        return Attribute::set(function (?string $valor): ?string {
            $digitos = preg_replace('/\D/', '', (string) $valor);

            return $digitos === '' ? null : $digitos;
        });
    }

    protected function uf(): Attribute
    {
        return Attribute::set(fn (?string $valor): ?string => blank($valor) ? null : mb_strtoupper(trim($valor)));
    }

    /**
     * Endereço numa linha: "Rua X, 10, apto 2 - Centro - Rio de Janeiro/RJ - CEP 20000-000".
     */
    public function emUmaLinha(): string
    {
        $rua = collect([$this->logradouro, $this->numero, $this->complemento])->filter()->implode(', ');
        $cidade = collect([$this->cidade, $this->uf])->filter()->implode('/');
        $cep = $this->cep ? 'CEP '.preg_replace('/(\d{5})(\d{3})/', '$1-$2', $this->cep) : null;

        return collect([$rua, $this->bairro, $cidade, $cep])->filter()->implode(' - ');
    }
}
