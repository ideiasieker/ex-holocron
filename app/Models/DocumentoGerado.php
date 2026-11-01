<?php

namespace App\Models;

use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento gerado a partir de um modelo, guardado no OneDrive (pasta "Contratos" do cliente).
 */
class DocumentoGerado extends Model
{
    use RegistraExclusao;

    protected $table = 'documentos_gerados';

    /**
     * @var list<string>
     */
    protected $fillable = ['contrato_id', 'modelo_id', 'nome', 'docx_item_id', 'pdf_item_id', 'web_url', 'gerado_por'];

    /**
     * @return BelongsTo<Contrato, $this>
     */
    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }
}
