<?php

namespace App\Models;

use App\Enums\EventoCaso;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento do histórico do processo, com autor, data e hora. Inclui o histórico que vinha dos casos.
 */
class ProcessoLinhaTempo extends Model
{
    use RegistraExclusao;

    protected $table = 'processo_linha_tempo';

    /**
     * @var list<string>
     */
    protected $fillable = ['processo_id', 'tipo', 'descricao', 'dados', 'usuario_id', 'ocorrido_em'];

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
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
