<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * E-mail de um usuário além do de acesso. Os pessoais podem receber cópia das notificações.
 */
class UsuarioEmail extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'usuario_emails';

    /**
     * @var list<string>
     */
    protected $fillable = ['usuario_id', 'email', 'tipo', 'receber_copia'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['receber_copia' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
