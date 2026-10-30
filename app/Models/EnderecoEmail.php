<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Endereço (alias) de e-mail de um usuário. Cada usuário vê e envia só pelos
 * próprios endereços (núcleo D-32, D-23c).
 */
class EnderecoEmail extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'enderecos_email';

    /**
     * @var list<string>
     */
    protected $fillable = ['caixa_id', 'endereco', 'nome_exibicao', 'usuario_id', 'principal'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['principal' => 'boolean'];
    }

    /**
     * @return BelongsTo<CaixaEmail, $this>
     */
    public function caixa(): BelongsTo
    {
        return $this->belongsTo(CaixaEmail::class, 'caixa_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
