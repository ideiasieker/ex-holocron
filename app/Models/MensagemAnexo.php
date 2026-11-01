<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anexo de mensagem interna: referência a um arquivo do OneDrive.
 */
class MensagemAnexo extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'mensagem_anexos';

    /**
     * @var list<string>
     */
    protected $fillable = ['mensagem_interna_id', 'onedrive_item_id', 'nome', 'tamanho', 'criado_por'];

    /**
     * @return BelongsTo<MensagemInterna, $this>
     */
    public function mensagem(): BelongsTo
    {
        return $this->belongsTo(MensagemInterna::class, 'mensagem_interna_id');
    }
}
