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
    protected $fillable = ['nome', 'endereco', 'telefone', 'email', 'oab', 'advogado_responsavel', 'banco', 'pix'];

    public static function atual(): self
    {
        return self::query()->firstOrNew([]);
    }
}
