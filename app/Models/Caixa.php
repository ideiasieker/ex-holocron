<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Caixa de origem dos lançamentos (N - Novos, CR - Criminal, Djuric Advocacia...). Criado pelo administrador.
 */
class Caixa extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'descricao', 'ativo', 'criado_por'];

    /**
     * @return array<string, string>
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
     * @return HasMany<Lancamento, $this>
     */
    public function lancamentos(): HasMany
    {
        return $this->hasMany(Lancamento::class);
    }
}
