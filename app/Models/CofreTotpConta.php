<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Conta de acesso com segredo TOTP (D63). O segredo fica criptografado e nunca sai do servidor:
 * a tela recebe só o código gerado.
 */
#[Hidden(['segredo'])]
class CofreTotpConta extends Model
{
    use Auditavel, HasFactory, RegistraExclusao, TemCodigoPublico;

    protected $table = 'cofre_totp_contas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'titulo', 'emissor', 'conta', 'segredo', 'digitos', 'periodo', 'algoritmo', 'criado_por',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'segredo' => 'encrypted',
            'digitos' => 'integer',
            'periodo' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cofre_totp_conta_usuario', 'conta_id', 'usuario_id')
            ->withPivot('concedido_por')
            ->withTimestamps();
    }

    /**
     * Administrador vê todas; os demais, só as que criaram ou que receberam compartilhamento.
     *
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeVisivelPara(Builder $consulta, User $usuario): Builder
    {
        if ($usuario->ativo && $usuario->perfil === Perfil::Administrador) {
            return $consulta;
        }

        return $consulta->where(function (Builder $filtro) use ($usuario): void {
            $filtro->where('criado_por', $usuario->id)
                ->orWhereHas('usuarios', fn (Builder $compartilhado) => $compartilhado->whereKey($usuario->id));
        });
    }

    public function visivelPara(User $usuario): bool
    {
        return static::query()->whereKey($this->getKey())->visivelPara($usuario)->exists();
    }
}
