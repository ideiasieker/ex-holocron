<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Inscrição na OAB de um usuário. Um usuário pode ter várias.
 */
class UsuarioOab extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'usuario_oabs';

    /**
     * @var list<string>
     */
    protected $fillable = ['usuario_id', 'oab_numero', 'oab_uf', 'principal'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['principal' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
