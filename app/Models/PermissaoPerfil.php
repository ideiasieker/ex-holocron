<?php

namespace App\Models;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma célula da matriz de permissões: o perfil pode (ou não) fazer a ação no módulo.
 */
class PermissaoPerfil extends Model
{
    use Auditavel, RegistraExclusao;

    protected $table = 'permissoes_perfil';

    /**
     * @var list<string>
     */
    protected $fillable = ['perfil', 'modulo', 'acao', 'permitido'];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'perfil' => Perfil::class,
            'modulo' => Modulo::class,
            'acao' => AcaoPermissao::class,
            'permitido' => 'boolean',
        ];
    }
}
