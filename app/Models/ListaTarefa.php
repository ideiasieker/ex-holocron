<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Support\NormalizadorBusca;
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

    /** Nome da lista única do escritório: todas as tarefas ficam nela. */
    public const NOME_UNICA = 'Tarefas da Equipe';

    /**
     * Lista única de tarefas do escritório. É criada se ainda não existir e volta se estiver excluída.
     */
    public static function unica(): self
    {
        $lista = self::withTrashed()->firstOrCreate(
            ['nome_busca' => NormalizadorBusca::normalizar(self::NOME_UNICA)],
            ['nome' => self::NOME_UNICA, 'ativo' => true],
        );

        if ($lista->trashed()) {
            $lista->restore();
        }

        return $lista;
    }
}
