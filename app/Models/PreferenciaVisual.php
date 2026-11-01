<?php

namespace App\Models;

use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cores personalizadas de um usuário. Sem cores (nulo) vale o tema atual.
 */
class PreferenciaVisual extends Model
{
    use RegistraExclusao;

    protected $table = 'preferencias_visuais';

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'cores', 'painel'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['cores' => 'array', 'painel' => 'array'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
