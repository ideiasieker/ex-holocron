<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mensagem interna entre usuários, vinculável a processo (D27, D28).
 */
class MensagemInterna extends Model
{
    use Auditavel, RegistraExclusao, TemCodigoPublico;

    protected $table = 'mensagens_internas';

    /**
     * @var list<string>
     */
    protected $fillable = ['remetente_id', 'assunto', 'corpo', 'resposta_a_id', 'processo_id'];

    /**
     * Remetente e destinatários veem; o administrador vê todas (D26).
     */
    public function visivelPara(User $usuario): bool
    {
        return $this->remetente_id === $usuario->id
            || $usuario->perfil === Perfil::Administrador
            || $this->destinatarios()->whereKey($usuario->id)->exists();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function destinatarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mensagem_destinatario', 'mensagem_id', 'usuario_id')
            ->withPivot('lida_em')
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function remetente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remetente_id');
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return HasMany<MensagemInterna, $this>
     */
    public function respostas(): HasMany
    {
        return $this->hasMany(MensagemInterna::class, 'resposta_a_id');
    }

    /**
     * @return HasMany<MensagemAnexo, $this>
     */
    public function anexos(): HasMany
    {
        return $this->hasMany(MensagemAnexo::class, 'mensagem_interna_id');
    }
}
