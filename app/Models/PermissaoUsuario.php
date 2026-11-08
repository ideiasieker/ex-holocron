<?php

namespace App\Models;

use App\Enums\AcaoPermissao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Exceção de permissão de um usuário: liberar ou remover uma ação de um módulo ou de um item do menu.
 * Sem exceção (permitido nulo), vale o perfil.
 */
class PermissaoUsuario extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'permissoes_usuario';

    /**
     * @var list<string>
     */
    protected $fillable = ['usuario_id', 'chave', 'acao', 'permitido'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'acao' => AcaoPermissao::class,
            'permitido' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
