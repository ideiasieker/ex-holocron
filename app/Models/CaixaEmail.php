<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Caixa física de e-mail no servidor (núcleo D-32a). A senha fica
 * criptografada e fora da auditoria. Sincronização por IMAP na Fase 4.
 */
#[Hidden(['senha'])]
class CaixaEmail extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'caixas_email';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nome', 'endereco', 'imap_servidor', 'imap_porta', 'smtp_servidor', 'smtp_porta',
        'seguranca', 'login', 'senha', 'ativo', 'sincronizado_em', 'ultimo_uid', 'ultimo_erro',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'senha' => 'encrypted',
            'ativo' => 'boolean',
            'sincronizado_em' => 'datetime',
        ];
    }

    /**
     * @return HasMany<EnderecoEmail, $this>
     */
    public function enderecos(): HasMany
    {
        return $this->hasMany(EnderecoEmail::class, 'caixa_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caixa_usuario', 'caixa_id', 'usuario_id')->withTimestamps();
    }
}
