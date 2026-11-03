<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de telefone do contato, cadastrado em Configurações › Listas.
 */
class TipoTelefone extends Model
{
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    protected $table = 'tipos_telefone';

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
}
