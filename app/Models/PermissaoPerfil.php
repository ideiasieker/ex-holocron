<?php

namespace App\Models;

use App\Enums\AcaoPermissao;
use App\Enums\Perfil;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\RegistraExclusao;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma célula da matriz de permissões: o perfil pode (ou não) fazer a ação na chave.
 * A chave é um módulo ("financeiro") ou um item do menu ("menu.configuracoes-usuarios").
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
            'acao' => AcaoPermissao::class,
            'permitido' => 'boolean',
        ];
    }

    /**
     * A chave é texto livre (módulo ou item do menu). Aceita o enum do módulo por compatibilidade.
     */
    protected function modulo(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $valor): string => $valor instanceof \BackedEnum ? (string) $valor->value : (string) $valor,
        );
    }
}
