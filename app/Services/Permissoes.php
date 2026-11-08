<?php

namespace App\Services;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\PermissaoPerfil;
use App\Models\PermissaoUsuario;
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
 * A decisão sai de três camadas, nesta ordem: exceção do usuário (permissoes_usuario),
 * matriz do perfil (permissoes_perfil) e padrão (MatrizPermissoes). Itens do menu
 * têm chave própria ("menu.<item>") e a ação "acessar". O administrador não sofre exceções.
 */
class Permissoes
{
    /**
     * Matriz de cada perfil já carregada nesta requisição.
     *
     * @var array<string, array<string, bool>>
     */
    private array $carregadas = [];

    /**
     * Exceções de cada usuário já carregadas nesta requisição.
     *
     * @var array<int, array<string, bool>>
     */
    private array $excecoes = [];

    public function pode(User $usuario, Modulo $modulo, AcaoPermissao $acao): bool
    {
        if (! $usuario->ativo) {
            return false;
        }

        if ($usuario->perfil === Perfil::Administrador && $this->administradorPode($modulo, $acao)) {
            return true;
        }

        $chave = $modulo->value.'.'.$acao->value;
        $excecao = $this->excecoesDo($usuario)[$chave] ?? null;

        if ($excecao !== null) {
            return $excecao;
        }

        return $this->matriz($usuario->perfil)[$chave]
            ?? MatrizPermissoes::padrao($usuario->perfil, $modulo, $acao);
    }

    /**
     * Item do menu visível para o usuário (ação "acessar" da chave). Itens sem linha valem como liberados.
     */
    public function podeItem(User $usuario, string $chaveDoItem): bool
    {
        if (! $usuario->ativo) {
            return false;
        }

        if ($usuario->perfil === Perfil::Administrador) {
            return true;
        }

        $chave = $chaveDoItem.'.'.AcaoPermissao::Acessar->value;
        $excecao = $this->excecoesDo($usuario)[$chave] ?? null;

        if ($excecao !== null) {
            return $excecao;
        }

        return $this->matriz($usuario->perfil)[$chave] ?? true;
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
    private function excecoesDo(User $usuario): array
    {
        if (! $usuario->exists) {
            return [];
        }

        return $this->excecoes[$usuario->id] ??= PermissaoUsuario::query()
            ->where('usuario_id', $usuario->id)
            ->whereNotNull('permitido')
            ->get()
            ->mapWithKeys(fn (PermissaoUsuario $linha): array => [
                $linha->chave.'.'.$linha->acao->value => $linha->permitido,
            ])
            ->all();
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
                $linha->modulo.'.'.$linha->acao->value => $linha->permitido,
            ])
            ->all();
    }
}
