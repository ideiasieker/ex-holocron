<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Contrato ou procuração do cliente, ligado a um ou mais processos ou casos.
 */
class Contrato extends Model
{
    use Auditavel, RegistraExclusao;

    public const GERADO = 'gerado';

    public const ASSINADO = 'assinado';

    protected $table = 'contratos';

    /**
     * @var list<string>
     */
    protected $fillable = ['contato_id', 'atendimento_id', 'tipo', 'situacao', 'data_assinatura', 'valor_inicial', 'valor_parcela', 'quantidade_parcelas', 'documento_assinado_item_id', 'documento_assinado_nome', 'previa_modelo_id', 'previa_nome', 'previa_docx_item_id', 'previa_pdf_item_id', 'previa_pdf_web_url', 'dia_vencimento'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['data_assinatura' => 'date', 'valor_inicial' => 'decimal:2', 'valor_parcela' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<Contato, $this>
     */
    /**
     * Atendimento que originou o contrato (quando foi gerado a partir dele).
     *
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    /**
     * @return BelongsToMany<Processo, $this>
     */
    public function processos(): BelongsToMany
    {
        return $this->belongsToMany(Processo::class, 'contrato_processo');
    }

    /**
     * @return HasMany<Lancamento, $this>
     */
    public function lancamentos(): HasMany
    {
        return $this->hasMany(Lancamento::class);
    }

    /**
     * @return HasMany<DocumentoGerado, $this>
     */
    public function documentosGerados(): HasMany
    {
        return $this->hasMany(DocumentoGerado::class);
    }
}
