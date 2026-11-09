<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuração de um tipo de e-mail automático (ligado, destinatários, antecedência e texto).
 */
class DisparoConfiguracao extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'disparos_configuracoes';

    /**
     * @var list<string>
     */
    protected $fillable = ['tipo', 'ativo', 'destinatarios', 'antecedencia_horas', 'assunto', 'corpo', 'secoes', 'aparencia'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'destinatarios' => 'array',
            'antecedencia_horas' => 'integer',
            'secoes' => 'array',
            'aparencia' => 'array',
        ];
    }
}
