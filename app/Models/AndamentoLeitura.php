<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Um andamento lido por um usuário. Cada usuário tem a própria leitura.
 */
class AndamentoLeitura extends Model
{
    use SoftDeletes;

    protected $table = 'andamento_leituras';

    protected $fillable = ['andamento_id', 'user_id', 'lido_em'];

    protected function casts(): array
    {
        return ['lido_em' => 'datetime'];
    }

    public function andamento(): BelongsTo
    {
        return $this->belongsTo(Andamento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
