<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lembrete de 24h enviado a um cliente externo (audiência, evento ou atendimento).
 */
class LembreteEnviado extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'lembretes_enviados';

    /**
     * @var list<string>
     */
    protected $fillable = ['tipo', 'registro_id', 'contato_id', 'inicio_registro', 'email', 'enviado_em'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio_registro' => 'datetime',
            'enviado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }
}
