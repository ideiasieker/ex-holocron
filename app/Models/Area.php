<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Área do direito: cível, trabalhista, eleitoral etc. (modelo de dados 1.0).
 */
class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'pasta_prefixo', 'pasta_nome', 'ativo', 'cria_pastas_documentos'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'cria_pastas_documentos' => 'boolean'];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }
}
