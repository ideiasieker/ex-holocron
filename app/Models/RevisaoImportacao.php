<?php

namespace App\Models;

use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Revisão de um registro importado do Astrea. Só o administrador aprova.
 */
class RevisaoImportacao extends Model
{
    use RegistraExclusao;

    public const PENDENTE = 'pendente';

    public const APROVADO = 'aprovado';

    public const REVISAR = 'revisar';

    protected $table = 'revisoes_importacao';

    /**
     * @var list<string>
     */
    protected $fillable = ['importacao_externa_id', 'status', 'observacao', 'aprovado_por', 'aprovado_em'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aprovado_em' => 'datetime'];
    }

    /**
     * @return BelongsTo<ImportacaoExterna, $this>
     */
    public function importacao(): BelongsTo
    {
        return $this->belongsTo(ImportacaoExterna::class, 'importacao_externa_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function aprovador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprovado_por');
    }
}
