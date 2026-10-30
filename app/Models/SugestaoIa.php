<?php

namespace App\Models;

use App\Enums\OrigemSugestao;
use App\Enums\SituacaoSugestao;
use App\Enums\TipoSugestao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Sugestão da IA ou de um fluxo (D15; núcleo D-106). Só vale depois que uma
 * pessoa confirma, edita ou descarta, pelo serviço App\Services\Sugestoes.
 */
class SugestaoIa extends Model
{
    use Auditavel, RegistraExclusao, TemCodigoPublico;

    protected $table = 'sugestoes_ia';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'referencia_type',
        'referencia_id',
        'tipo',
        'origem',
        'conteudo',
        'dados_propostos',
        'situacao',
        'revisado_por',
        'revisado_em',
        'observacao_revisao',
        'resultado_type',
        'resultado_id',
        'workflow_execucao_id',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoSugestao::class,
            'origem' => OrigemSugestao::class,
            'situacao' => SituacaoSugestao::class,
            'dados_propostos' => 'array',
            'revisado_em' => 'datetime',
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
     * @return MorphTo<Model, $this>
     */
    public function resultado(): MorphTo
    {
        return $this->morphTo();
    }
}
