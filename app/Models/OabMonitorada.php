<?php

namespace App\Models;

use App\Enums\TipoOabMonitorada;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * OAB pesquisada nos canais de publicação, com quem recebe as publicações
 * dela. O advogado do escritório usa a OAB do próprio cadastro de usuário;
 * advogado de fora e sociedade têm a OAB gravada aqui.
 */
class OabMonitorada extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'oabs_monitoradas';

    /**
     * @var list<string>
     */
    protected $fillable = ['tipo', 'usuario_id', 'nome', 'oab_numero', 'oab_uf', 'ativo', 'criado_por'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoOabMonitorada::class,
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * Quem recebe as publicações desta OAB.
     *
     * @return BelongsToMany<User, $this>
     */
    public function destinatarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'oab_monitorada_usuario', 'oab_monitorada_id', 'usuario_id')->withTimestamps();
    }

    public function nomeExibido(): string
    {
        return $this->usuario?->name ?? (string) $this->nome;
    }

    public function numero(): ?string
    {
        return $this->oab_numero ?? ($this->usuario_id !== null ? $this->usuario?->oab_numero : null);
    }

    public function uf(): ?string
    {
        return $this->oab_uf ?? ($this->usuario_id !== null ? $this->usuario?->oab_uf : null);
    }

    /**
     * Ex.: "OAB/RJ 123.456" ou "OAB/RJ 1.234 (sociedade)".
     */
    public function inscricao(): string
    {
        if (blank($this->numero())) {
            return 'OAB não informada';
        }

        return 'OAB/'.$this->uf().' '.$this->numero().($this->tipo === TipoOabMonitorada::Sociedade ? ' (sociedade)' : '');
    }
}
