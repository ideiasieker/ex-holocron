<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Telefone do contato, guardado só com dígitos (especificação 8.1 e 8.7).
 */
class ContatoTelefone extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['contato_id', 'numero', 'descricao', 'whatsapp', 'principal'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'whatsapp' => 'boolean',
            'principal' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    protected function numero(): Attribute
    {
        return Attribute::set(fn (?string $valor): string => preg_replace('/\D/', '', (string) $valor));
    }

    /**
     * Número com máscara: (21) 99999-9999 ou (21) 3333-4444.
     */
    public function numeroFormatado(): string
    {
        return match (strlen($this->numero)) {
            11 => preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $this->numero),
            10 => preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $this->numero),
            default => $this->numero,
        };
    }
}
