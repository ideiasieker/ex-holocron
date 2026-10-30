<?php

namespace App\Models;

use App\Enums\LadoAdvogado;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * Advogado que atua no processo (modelo de dados 1.0, seção 2.5): ou é
 * usuário do escritório, ou é externo identificado por nome e OAB. Nunca os dois.
 */
class AdvogadoVinculado extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'advogados_vinculados';

    /**
     * @var list<string>
     */
    protected $fillable = ['processo_id', 'usuario_id', 'nome_externo', 'oab_numero', 'oab_uf', 'lado'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['lado' => LadoAdvogado::class];
    }

    protected static function booted(): void
    {
        static::saving(function (AdvogadoVinculado $advogado): void {
            $interno = $advogado->usuario_id !== null;
            $externo = filled($advogado->nome_externo) && filled($advogado->oab_numero) && filled($advogado->oab_uf);
            $algumDadoExterno = filled($advogado->nome_externo) || filled($advogado->oab_numero) || filled($advogado->oab_uf);

            if ($interno === $externo || ($interno && $algumDadoExterno)) {
                throw new InvalidArgumentException('Informe o usuário do escritório ou o advogado externo (nome, OAB e UF), nunca os dois.');
            }
        });
    }

    /**
     * @return BelongsTo<Processo, $this>
     */
    public function processo(): BelongsTo
    {
        return $this->belongsTo(Processo::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
