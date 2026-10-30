<?php

namespace App\Models;

use App\Enums\ModalidadeAtendimento;
use App\Enums\ResultadoAtendimento;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Database\Factories\AtendimentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Registro do que foi conversado com o contato (núcleo D-77 a D-89).
 * Pode originar um caso (D39).
 */
class Atendimento extends Model
{
    /** @use HasFactory<AtendimentoFactory> */
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'descricao',
        'realizado_em',
        'modalidade',
        'link_meet',
        'link_gravacao',
        'area_id',
        'resultado',
        'resultado_detalhe',
        'poderes_procuracao',
        'clausulas_contrato',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'realizado_em' => 'datetime',
            'modalidade' => ModalidadeAtendimento::class,
            'resultado' => ResultadoAtendimento::class,
        ];
    }

    /**
     * @return BelongsToMany<Contato, $this>
     */
    public function contatos(): BelongsToMany
    {
        return $this->belongsToMany(Contato::class, 'atendimento_contato')
            ->withPivot('principal')
            ->withTimestamps();
    }

    /**
     * Contato principal para comunicações (D-78).
     */
    public function contatoPrincipal(): ?Contato
    {
        return $this->contatos()->wherePivot('principal', true)->first();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function responsaveis(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'atendimento_usuario', 'atendimento_id', 'usuario_id')->withTimestamps();
    }

    /**
     * @return HasMany<AtendimentoProposta, $this>
     */
    public function propostas(): HasMany
    {
        return $this->hasMany(AtendimentoProposta::class)->orderBy('versao');
    }

    /**
     * @return HasMany<AtendimentoDocumento, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(AtendimentoDocumento::class);
    }

    /**
     * @return HasMany<AtendimentoRegistro, $this>
     */
    public function registros(): HasMany
    {
        return $this->hasMany(AtendimentoRegistro::class);
    }

    /**
     * @return HasMany<Caso, $this>
     */
    public function casos(): HasMany
    {
        return $this->hasMany(Caso::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}
