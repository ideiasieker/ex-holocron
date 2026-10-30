<?php

namespace App\Models;

use App\Enums\SituacaoSolicitacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Pedido de remarcação de prazo ou audiência (núcleo D-85a). Qualquer
 * usuário pede, com motivo; Administrador ou Advogado Principal decide.
 */
class SolicitacaoRemarcacao extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'solicitacoes_remarcacao';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'referencia_type',
        'referencia_id',
        'dados_propostos',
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
            'dados_propostos' => 'array',
            'situacao' => SituacaoSolicitacao::class,
            'decidido_em' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }
}
