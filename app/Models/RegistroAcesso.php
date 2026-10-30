<?php

namespace App\Models;

use App\Enums\MotivoAcesso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Quem abriu um registro sigiloso ou privado, e quando (núcleo D-67; D26).
 * Imutável: só aceita inclusão.
 */
class RegistroAcesso extends Model
{
    protected $table = 'registros_acesso';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['usuario_id', 'referencia_type', 'referencia_id', 'motivo', 'ip', 'user_agent', 'acessado_em'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'motivo' => MotivoAcesso::class,
            'acessado_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Registro de acesso não pode ser alterado.'));
        static::deleting(fn (): never => throw new LogicException('Registro de acesso não pode ser excluído.'));
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
