<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de contrato ou procuração: o .docx fica na pasta de modelos do OneDrive e é editado no Word Online.
 */
class ModeloDocumento extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'modelos_documento';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'tipo', 'item_onedrive_id', 'nome_arquivo', 'ativo', 'criado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }
}
