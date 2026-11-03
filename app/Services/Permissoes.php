<?php

namespace App\Services;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\PermissaoPerfil;
use App\Models\User;
use App\Support\MatrizPermissoes;
use Illuminate\Database\Eloquent\Model;

/**
 * Permissões em três eixos (contexto v0.2, seção 7.1; D35):
 *
 * - módulo: pode entrar? (ação "acessar")
 * - ação: pode criar, editar ou excluir?
 * - registro: pode ver este registro específico?
 *
 * Os dois primeiros eixos vêm da tabela permissoes_perfil. Se faltar uma
 * linha, vale o padrão de MatrizPermissoes. O eixo registro é decidido pelo
 * próprio model, no método visivelPara(User), quando ele existir.
 */
class Permissoes
{
    /**
     * Matriz já carregada nesta requisição, por perfil.
     *
     * @var array<string, array<string, bool>>
     */
    private array $carregadas = [];

    public function pode(User $usuario, Modulo $modulo, AcaoPermissao $acao): bool
    {
        if (! $usuario->ativo) {
            return false;
        }

        if ($usuario->perfil === Perfil::Administrador && $this->administradorPode($modulo, $acao)) {
            return true;
        }

        $matriz = $this->matriz($usuario->perfil);

        return $matriz[$modulo->value.'.'.$acao->value]
            ?? MatrizPermissoes::padrao($usuario->perfil, $modulo, $acao);
    }

    /**
     * O administrador tem todas as ações, exceto alterar ou excluir a auditoria,
     * que não muda para ninguém.
     */
    private function administradorPode(Modulo $modulo, AcaoPermissao $acao): bool
    {
        return ! ($modulo === Modulo::Auditoria && in_array($acao, [AcaoPermissao::Editar, AcaoPermissao::Excluir], true));
    }

    /**
     * Eixo registro. Sem regra própria no model, o registro é visível a quem
     * entra no módulo.
     */
    public function podeVerRegistro(User $usuario, Model $registro): bool
    {
        if (! method_exists($registro, 'visivelPara')) {
            return true;
        }

        return (bool) $registro->visivelPara($usuario);
    }

    /**
     * @return array<string, bool>
     */
    private function matriz(Perfil $perfil): array
    {
        return $this->carregadas[$perfil->value] ??= PermissaoPerfil::query()
            ->where('perfil', $perfil->value)
            ->get()
            ->mapWithKeys(fn (PermissaoPerfil $linha): array => [
                $linha->modulo->value.'.'.$linha->acao->value => $linha->permitido,
            ])
            ->all();
    }
}
