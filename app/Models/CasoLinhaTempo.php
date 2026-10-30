<?php

namespace App\Models;

use App\Enums\EventoCaso;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento do histórico do caso, com autor, data e hora (D40).
 */
class CasoLinhaTempo extends Model
{
    use RegistraExclusao;

    protected $table = 'caso_linha_tempo';

    /**
     * @var list<string>
     */
    protected $fillable = ['caso_id', 'tipo', 'descricao', 'dados', 'usuario_id', 'ocorrido_em'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => EventoCaso::class,
            'dados' => 'array',
            'ocorrido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Caso, $this>
     */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
