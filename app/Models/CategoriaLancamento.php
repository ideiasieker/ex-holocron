<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Categoria dos lançamentos financeiros. "eh_salario" identifica os pagamentos de salário.
 */
class CategoriaLancamento extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao;

    protected $table = 'categorias_lancamento';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'eh_salario', 'ativo', 'criado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['eh_salario' => 'boolean', 'ativo' => 'boolean'];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }
}
