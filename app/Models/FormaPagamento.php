<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Forma de pagamento de um lançamento, cadastrada em Configurações › Listas.
 */
class FormaPagamento extends Model
{
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    protected $table = 'formas_pagamento';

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
