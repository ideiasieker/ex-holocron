<?php

namespace App\Models;

use App\Enums\EscopoRegraRateio;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regra de rateio com vigência (D11 a D13, D16). Visível só a
 * Administrador e Advogado Principal (especificação 7.2). Criar e editar
 * pelo serviço App\Services\RegrasRateio, que confere a soma de 100%.
 */
class RegraRateio extends Model
{
    use Auditavel, NormalizaBusca, RegistraExclusao, TemCodigoPublico;

    protected $table = 'regras_rateio';

    /**
     * @var list<string>
     */
    protected $fillable = ['nome', 'escopo', 'area_id', 'caixa_id', 'excluir_salarios', 'vigencia_inicio', 'vigencia_fim', 'ativo'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'escopo' => EscopoRegraRateio::class,
            'excluir_salarios' => 'boolean',
            'vigencia_inicio' => 'date',
            'vigencia_fim' => 'date',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['nome'];
    }

    public function vigenteEm(\DateTimeInterface $data): bool
    {
        return $this->ativo
            && $this->vigencia_inicio->lessThanOrEqualTo($data)
            && ($this->vigencia_fim === null || $this->vigencia_fim->greaterThanOrEqualTo($data));
    }

    /**
     * @return HasMany<RegraRateioItem, $this>
     */
    public function itens(): HasMany
    {
        return $this->hasMany(RegraRateioItem::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
