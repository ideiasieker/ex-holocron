<?php

namespace App\Models;

use App\Enums\SituacaoSolicitacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pedido de exclusão definitiva (hard delete), que só acontece com a
 * aprovação do administrador (contexto v0.2, seção 7.3). Guarda uma cópia
 * dos dados do registro.
 */
class SolicitacaoExclusao extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'solicitacoes_exclusao';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'referencia_type',
        'referencia_id',
        'dados_registro',
        'motivo',
        'solicitante_id',
        'situacao',
        'decidido_por',
        'decidido_em',
        'observacao_decisao',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'dados_registro' => 'array',
            'situacao' => SituacaoSolicitacao::class,
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }
}
