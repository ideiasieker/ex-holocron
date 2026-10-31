<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comentário da tarefa, em thread (especificação 8.1), com menções "@Nome"
 * (ids em mencionados, ver App\Support\Mencoes).
 */
class TarefaComentario extends Model
{
    use Auditavel, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['tarefa_id', 'resposta_a_id', 'autor_id', 'texto', 'mencionados'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['mencionados' => 'array'];
    }

    /**
     * @return BelongsTo<Tarefa, $this>
     */
    public function tarefa(): BelongsTo
    {
        return $this->belongsTo(Tarefa::class);
    }

    /**
     * @return HasMany<TarefaComentario, $this>
     */
    public function respostas(): HasMany
    {
        return $this->hasMany(TarefaComentario::class, 'resposta_a_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }
}
