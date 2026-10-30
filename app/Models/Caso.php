<?php

namespace App\Models;

use App\Enums\NivelAcesso;
use App\Enums\SituacaoCaso;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\VinculaContatos;
use Database\Factories\CasoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Caso: trabalho jurídico antes do processo (revisão 1.1, seção 3; núcleo
 * D-05, D-68 a D-76). Nasce de um atendimento ou direto, continua como caso
 * ou vira processo (D39).
 */
class Caso extends Model
{
    /** @use HasFactory<CasoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico, VinculaContatos;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'atendimento_id',
        'processo_id',
        'descricao',
        'situacao',
        'area_id',
        'nivel_acesso',
        'equipe_id',
        'regra_rateio_id',
        'convertido_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'situacao' => SituacaoCaso::class,
            'nivel_acesso' => NivelAcesso::class,
            'convertido_em' => 'datetime',
        ];
    }

    protected function tabelaDeContatos(): string
    {
        return 'caso_contato';
    }

    public function foiConvertido(): bool
    {
        return $this->processo_id !== null;
    }

    /**
     * Origem do caso: o atendimento, ou nenhum quando aberto direto (D-69).
     *
     * @return BelongsTo<Atendimento, $this>
     */
    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caso_usuario', 'caso_id', 'usuario_id')
            ->withPivot('papel')
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
