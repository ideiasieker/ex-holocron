<?php

namespace App\Models;

use App\Enums\FontePublicacao;
use App\Enums\GatilhoWorkflow;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\VinculoPublicacao;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\Concerns\TemEtiquetas;
use App\Notifications\PublicacaoSemProcesso;
use App\Support\Gatilhos;
use App\Support\Importacao;
use Database\Factories\PublicacaoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Notification;

/**
 * Fato bruto coletado de fonte externa, nunca interpretado como prazo
 * (modelo de dados 1.0, seção 3; núcleo D-102 a D-111).
 */
class Publicacao extends Model
{
    /** @use HasFactory<PublicacaoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico, TemEtiquetas;

    protected $table = 'publicacoes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'fonte',
        'id_externo',
        'tribunal',
        'numero_processo_bruto',
        'processo_id',
        'orgao',
        'tipo_ato',
        'data_disponibilizacao',
        'data_publicacao',
        'conteudo',
        'dados_estruturados',
        'coletado_em',
        'situacao',
        'tratada_por',
        'tratada_em',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fonte' => FontePublicacao::class,
            'vinculo' => VinculoPublicacao::class,
            'situacao' => SituacaoPublicacao::class,
            'data_disponibilizacao' => 'date',
            'data_publicacao' => 'date',
            'dados_estruturados' => 'array',
            'coletado_em' => 'datetime',
            'tratada_em' => 'datetime',
        ];
    }

    /**
     * Hash, vínculo e chave de deduplicação são calculados ao salvar: o
     * mesmo texto pode ser ato distinto em processos distintos (modelo 1.0, 3.2).
     */
    protected static function booted(): void
    {
        static::saving(function (Publicacao $publicacao): void {
            // Processo já cadastrado com o mesmo número CNJ: vínculo automático (decisão do administrador, 30/10/2026).
            if (! $publicacao->exists && $publicacao->processo_id === null) {
                $publicacao->processo_id = $publicacao->processoComOMesmoNumero()?->id;
            }

            $publicacao->hash_conteudo = hash('sha256', trim((string) $publicacao->conteudo));
            $publicacao->vinculo = $publicacao->processo_id === null ? VinculoPublicacao::Pendente : VinculoPublicacao::Vinculada;
            $publicacao->chave_deduplicacao = implode('|', [
                $publicacao->hash_conteudo,
                mb_strtoupper((string) $publicacao->tribunal),
                $publicacao->processo_id !== null
                    ? 'p'.$publicacao->processo_id
                    : 'n'.preg_replace('/\D/', '', (string) $publicacao->numero_processo_bruto),
            ]);
        });

        static::created(fn (Publicacao $publicacao) => Gatilhos::disparar(GatilhoWorkflow::PublicacaoRecebida, [
            'publicacao_id' => $publicacao->id,
            'processo_id' => $publicacao->processo_id,
            'tribunal' => $publicacao->tribunal,
        ]));

        static::created(function (Publicacao $publicacao): void {
            if (! Importacao::emCurso() && $publicacao->processo_id === null && ! $publicacao->processoJaCadastrado()) {
                Notification::send(
                    User::query()
                        ->where('ativo', true)
                        ->whereIn('perfil', [Perfil::Administrador, Perfil::AdvogadoPrincipal])
                        ->get(),
                    new PublicacaoSemProcesso($publicacao),
                );
            }
        });
    }

    /**
     * Existe processo com o mesmo número CNJ? Nesse caso falta só o vínculo,
     * não o cadastro.
     */
    public function processoJaCadastrado(): bool
    {
        return $this->processoComOMesmoNumero() !== null;
    }

    public function processoComOMesmoNumero(): ?Processo
    {
        $numero = preg_replace('/\D/', '', (string) $this->numero_processo_bruto);

        return $numero === '' ? null : Processo::query()->where('numero_cnj', $numero)->first();
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * OABs monitoradas pelas quais a publicação foi encontrada.
     *
     * @return BelongsToMany<OabMonitorada, $this>
     */
    public function oabs(): BelongsToMany
    {
        return $this->belongsToMany(OabMonitorada::class, 'publicacao_oab', 'publicacao_id', 'oab_monitorada_id')->withTimestamps();
    }

    /**
     * Pode tratar quem vê o processo ou recebe a OAB da publicação (decisão do administrador, 30/10/2026).
     */
    public function podeSerTratadaPor(User $usuario): bool
    {
        if ($this->processo === null || $this->processo->visivelPara($usuario)) {
            return true;
        }

        return $this->oabs()->whereHas('destinatarios', fn ($destinatarios) => $destinatarios->whereKey($usuario->id))->exists();
    }

    /**
     * @return HasOne<Prazo, $this>
     */
    public function prazo(): HasOne
    {
        return $this->hasOne(Prazo::class);
    }
}
