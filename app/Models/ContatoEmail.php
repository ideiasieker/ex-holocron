<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * E-mail do contato (especificação 8.1).
 */
class ContatoEmail extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['contato_id', 'tipo_email_id', 'email', 'descricao', 'principal'];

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

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $valor): string => mb_strtolower(trim((string) $valor)));
    }
}
