<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pasta do OneDrive ligada a um cliente (contato) ou processo
 * (especificação 8.3). O vínculo é pelo id do item, não pelo caminho.
 *
 * Tipos: principal (a pasta do cliente ou do processo), documentos e financeiro.
 */
class PastaOneDrive extends Model
{
    use Auditavel, RegistraExclusao;

    public const PRINCIPAL = 'principal';

    public const DOCUMENTOS = 'documentos';

    public const FINANCEIRO = 'financeiro';

    protected $table = 'pastas_onedrive';

    /**
     * @var list<string>
     */
    protected $fillable = ['referencia_type', 'referencia_id', 'tipo', 'drive_id', 'item_id', 'nome', 'web_url', 'criado_por'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }
}
