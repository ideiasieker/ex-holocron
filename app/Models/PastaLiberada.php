<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pasta do OneDrive que o administrador liberou a um usuário (D60).
 */
class PastaLiberada extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'pastas_liberadas';

    /**
     * @var list<string>
     */
    protected $fillable = ['usuario_id', 'item_id', 'nome', 'caminho', 'liberado_por'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
