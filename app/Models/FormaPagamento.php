<?php

namespace App\Models;

use App\Enums\FormaCobranca;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Forma de pagamento do honorário (inicial, parcelamento, êxito, à vista, pro bono), em Configurações › Financeiro.
 */
class FormaPagamento extends Model
{
    use Auditavel, HasFactory, NormalizaBusca, RegistraExclusao;

    protected $table = 'formas_pagamento';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'tipo', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'tipo' => FormaCobranca::class];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }
}
