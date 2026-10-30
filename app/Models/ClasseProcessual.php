<?php

namespace App\Models;

use App\Enums\TipoClasseProcessual;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\ClasseProcessualFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Classe processual, alinhada à tabela unificada do CNJ (modelo de dados 1.0, seção 2.2).
 */
class ClasseProcessual extends Model
{
    /** @use HasFactory<ClasseProcessualFactory> */
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    protected $table = 'classes_processuais';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'codigo_cnj', 'tipo', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoClasseProcessual::class,
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }
}
