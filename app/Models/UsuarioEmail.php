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

    /** Principal de comunicações: recebe resumos e mensagens do sistema. Só um por usuário. */
    public const TIPO_COMUNICACAO = 'comunicacao';

    /** E-mail pessoal, que pode receber cópia. */
    public const TIPO_PESSOAL = 'pessoal';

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
