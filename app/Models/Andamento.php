<?php

namespace App\Models;

use App\Enums\FontePublicacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Database\Factories\AndamentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Andamento (movimentação) do processo, sincronizado do DataJud, de
 * consulta ou lançado à mão (especificação 8.1). Pode originar prazo
 * processual (D42). O mesmo andamento não entra duas vezes.
 */
class Andamento extends Model
{
    /** @use HasFactory<AndamentoFactory> */
    use Auditavel, HasFactory, RegistraExclusao;

    /**
     * @var list<string>
     */
    protected $fillable = ['processo_id', 'data', 'descricao', 'fonte', 'codigo_movimento', 'id_externo', 'dados_estruturados', 'criado_por'];

    /** Quem registrou o andamento manual. */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'data' => 'datetime',
            'fonte' => FontePublicacao::class,
            'dados_estruturados' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Andamento $andamento): void {
            $andamento->chave_deduplicacao = implode('|', [
                $andamento->processo_id,
                $andamento->data?->format('Y-m-d H:i:s'),
                (string) $andamento->codigo_movimento,
                hash('sha256', trim((string) $andamento->descricao)),
            ]);
        });
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return HasMany<Prazo, $this>
     */
    public function prazos(): HasMany
    {
        return $this->hasMany(Prazo::class);
    }
}
