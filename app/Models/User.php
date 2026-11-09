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
use Illuminate\Support\Facades\DB;
use LogicException;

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
                throw new LogicException('Escolha o perfil do usuário: não existe perfil padrão (D50).');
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
            'testemunha' => 'boolean',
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
     * E-mail principal de comunicações: o marcado como comunicação ou, se não houver, o de acesso.
     */
    public function emailDeComunicacao(): string
    {
        return $this->emailsAdicionais()->where('tipo', UsuarioEmail::TIPO_COMUNICACAO)->value('email') ?? $this->email;
    }

    /**
     * Define o principal de comunicações (usado pelo administrador). Vazio ou igual ao de acesso volta ao padrão.
     */
    public function definirEmailDeComunicacao(?string $email): void
    {
        $email = $email === null || trim($email) === '' ? null : mb_strtolower(trim($email));

        DB::transaction(function () use ($email): void {
            $this->emailsAdicionais()->where('tipo', UsuarioEmail::TIPO_COMUNICACAO)->get()
                ->each(fn (UsuarioEmail $anterior) => $anterior->update(['tipo' => UsuarioEmail::TIPO_PESSOAL]));

            if ($email === null || $email === mb_strtolower((string) $this->email)) {
                return;
            }

            $registro = $this->emailsAdicionais()->withTrashed()->where('email', $email)->first();

            if ($registro?->trashed()) {
                throw new LogicException('Este e-mail já foi removido do cadastro. Use outro endereço.');
            }

            if ($registro !== null) {
                $registro->update(['tipo' => UsuarioEmail::TIPO_COMUNICACAO]);

                return;
            }

            $this->emailsAdicionais()->create(['email' => $email, 'tipo' => UsuarioEmail::TIPO_COMUNICACAO, 'receber_copia' => false]);
        });
    }

    /**
     * Destinos dos resumos: o e-mail de comunicações e as cópias marcadas, sem repetição.
     *
     * @return list<string>
     */
    public function destinosDoResumo(): array
    {
        $copias = $this->emailsAdicionais()->where('receber_copia', true)->pluck('email');

        return collect([$this->emailDeComunicacao()])
            ->merge($copias)
            ->map(fn ($email): string => mb_strtolower(trim((string) $email)))
            ->filter(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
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
