<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Notifications\RedefinicaoSenha;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'oab_numero', 'oab_uf', 'perfil', 'password', 'ativo', 'contato_id'])]
#[Hidden(['password', 'remember_token', 'agenda_chave_hash', 'dois_fatores_segredo', 'dois_fatores_codigos_recuperacao', 'dois_fatores_ultimo_passo'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditavel, HasFactory, NormalizaBusca, Notifiable, RegistraExclusao, TemCodigoPublico;

    /**
     * O perfil é obrigatório e não tem padrão: o administrador sempre escolhe (D50).
     */
    protected static function booted(): void
    {
        static::saving(function (User $usuario): void {
            if ($usuario->perfil === null) {
                throw new \LogicException('Escolha o perfil do usuário: não existe perfil padrão (D50).');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
            'dois_fatores_segredo' => 'encrypted',
            'dois_fatores_codigos_recuperacao' => 'array',
            'dois_fatores_confirmado_em' => 'datetime',
            'dois_fatores_ultimo_passo' => 'integer',
            'dois_fatores_dispensado' => 'boolean',
            'perfil' => Perfil::class,
            'agenda_chave_gerada_em' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function camposPesquisaveis(): array
    {
        return ['name'];
    }

    public function temDoisFatoresAtivo(): bool
    {
        return filled($this->dois_fatores_segredo) && $this->dois_fatores_confirmado_em !== null;
    }

    /**
     * O administrador pode dispensar o 2FA de um usuário (D33).
     */
    public function precisaDeDoisFatores(): bool
    {
        return ! $this->dois_fatores_dispensado;
    }

    public function eAdministrador(): bool
    {
        return $this->perfil === Perfil::Administrador;
    }

    /**
     * OABs cujas publicações este usuário recebe.
     *
     * @return BelongsToMany<OabMonitorada, $this>
     */
    public function oabsRecebidas(): BelongsToMany
    {
        return $this->belongsToMany(OabMonitorada::class, 'oab_monitorada_usuario', 'usuario_id', 'oab_monitorada_id')->withTimestamps();
    }

    /**
     * E-mail de redefinição de senha em português.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RedefinicaoSenha($token));
    }

    /**
     * E-mails do usuário além do de acesso (pessoais, com ou sem cópia das notificações).
     *
     * @return HasMany<UsuarioEmail, $this>
     */
    public function emailsAdicionais(): HasMany
    {
        return $this->hasMany(UsuarioEmail::class, 'usuario_id');
    }

    /**
     * Ficha de cadastro do usuário (mesmas abas da ficha de contato).
     *
     * @return BelongsTo<Contato, $this>
     */
    public function contato(): BelongsTo
    {
        return $this->belongsTo(Contato::class);
    }

    /** Equipes a que o usuário pertence (a busca por equipe usa esta relação). */
    public function equipes(): BelongsToMany
    {
        return $this->belongsToMany(Equipe::class, 'equipe_usuario', 'usuario_id', 'equipe_id')->withTimestamps();
    }
}
