<?php

namespace App\Models;

use App\Enums\TipoContagem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Versão do prazo (D08). Imutável: só aceita inclusão.
 */
class PrazoHistorico extends Model
{
    protected $table = 'prazo_historico';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prazo_id',
        'versao',
        'data_inicio',
        'dias',
        'tipo_contagem',
        'data_fim',
        'responsavel_id',
        'responsaveis_ids',
        'motivo',
        'autor_id',
        'criado_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo_contagem' => TipoContagem::class,
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'criado_em' => 'datetime',
            'responsaveis_ids' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('O histórico do prazo não pode ser alterado (D08).'));
        static::deleting(fn (): never => throw new LogicException('O histórico do prazo não pode ser excluído (D08).'));
    }

    /**
     * @return BelongsTo<Prazo, $this>
     */
    public function prazo(): BelongsTo
    {
        return $this->belongsTo(Prazo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }
}
