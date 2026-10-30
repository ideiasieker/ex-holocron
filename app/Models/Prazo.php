<?php

namespace App\Models;

use App\Enums\SituacaoPrazo;
use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Database\Factories\PrazoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LogicException;

/**
 * Prazo: versão atual num registro único, com histórico imutável de todas as
 * versões (D08; especificação 7.4). Um único responsável, obrigatório.
 * Criar e recalcular sempre pelo serviço App\Services\Prazos.
 */
class Prazo extends Model
{
    /** @use HasFactory<PrazoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'publicacao_id',
        'processo_id',
        'descricao',
        'tipo',
        'data_inicio',
        'dias',
        'tipo_contagem',
        'data_fim',
        'situacao',
        'responsavel_id',
        'versao',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoPrazo::class,
            'tipo_contagem' => TipoContagem::class,
            'situacao' => SituacaoPrazo::class,
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'dias' => 'integer',
            'versao' => 'integer',
        ];
    }

    /**
     * Campos que só mudam com nova versão (D08).
     *
     * @var list<string>
     */
    public const CAMPOS_VERSIONADOS = ['data_inicio', 'dias', 'tipo_contagem', 'data_fim', 'responsavel_id'];

    /**
     * Nunca sobrescreve: mudar data ou responsável sem nova versão é recusado.
     */
    protected static function booted(): void
    {
        static::updating(function (Prazo $prazo): void {
            if ($prazo->isDirty(self::CAMPOS_VERSIONADOS) && ! $prazo->isDirty('versao')) {
                throw new LogicException('Prazo não é sobrescrito: use App\Services\Prazos::recalcular(), que grava nova versão (D08).');
            }
        });
    }

    /**
     * @return HasMany<PrazoHistorico, $this>
     */
    public function historico(): HasMany
    {
        return $this->hasMany(PrazoHistorico::class)->orderBy('versao');
    }

    /**
     * @return MorphMany<SolicitacaoRemarcacao, $this>
     */
    public function solicitacoes(): MorphMany
    {
        return $this->morphMany(SolicitacaoRemarcacao::class, 'referencia');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<Publicacao, $this>
     */
    public function publicacao(): BelongsTo
    {
        return $this->belongsTo(Publicacao::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }
}
