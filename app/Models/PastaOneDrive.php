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
 * Tipos: principal (a pasta atual do cliente ou do processo), anterior (pastas
 * antigas, quando o cliente migrou de pasta), documentos e financeiro.
 */
class PastaOneDrive extends Model
{
    use Auditavel, RegistraExclusao;

    public const PRINCIPAL = 'principal';

    public const DOCUMENTOS = 'documentos';

    public const FINANCEIRO = 'financeiro';

    /** Contratos gerados e assinados do cliente (pasta "Contratos"). */
    public const CONTRATOS = 'contratos';

    /** Anexos de comentários de tarefas do cliente (pasta "Tarefas"). */
    public const TAREFAS = 'tarefas';

    /** Pasta antiga do cliente ou processo (ex.: R019, D185), depois da troca para a atual. */
    public const ANTERIOR = 'anterior';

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
