<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dados do escritório (uma única linha). Usados como campos nos modelos de documento.
 */
class EscritorioDados extends Model
{
    protected $table = 'escritorio_dados';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'endereco', 'telefone', 'email', 'oab', 'advogado_responsavel', 'banco', 'pix', 'cores_agenda', 'tema_padrao', 'personalizacoes', 'temas_oferecidos', 'datas_pagamento'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['cores_agenda' => 'array', 'personalizacoes' => 'array', 'temas_oferecidos' => 'array', 'datas_pagamento' => 'array'];
    }

    public static function atual(): self
    {
        return self::query()->firstOrNew([]);
    }
}
