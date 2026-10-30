<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\EquipeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Equipe cadastrada em Configurações e reutilizada em casos e processos (D-64).
 */
class Equipe extends Model
{
    /** @use HasFactory<EquipeFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'ativo'];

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
     * @return BelongsToMany<User, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'equipe_usuario', 'equipe_id', 'usuario_id')->withTimestamps();
    }
}
