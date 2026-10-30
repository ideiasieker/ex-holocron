<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lista de tarefas: agrupador livre criado pelo usuário (núcleo D-49).
 */
class ListaTarefa extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    protected $table = 'listas_tarefas';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'criado_por', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }

    /**
     * @return HasMany<Tarefa, $this>
     */
    public function tarefas(): HasMany
    {
        return $this->hasMany(Tarefa::class, 'lista_id');
    }
}
