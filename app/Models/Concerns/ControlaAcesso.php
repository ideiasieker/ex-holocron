<?php

namespace App\Models\Concerns;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Models\Equipe;
use App\Models\User;

/**
 * Eixo registro de caso e processo (núcleo D-57, D-59, D-66, D-70; modelo
 * 1.0, segredo de justiça):
 *
 * - Público: todos com acesso ao módulo veem.
 * - Privado: só Administrador, Advogado Principal e responsáveis vinculados.
 * - Por equipe: os mesmos, mais os membros da equipe escolhida.
 * - Segredo de justiça: como privado, mesmo que o nível diga outra coisa.
 *
 * O model precisa de nivel_acesso, equipe_id e responsaveis().
 */
trait ControlaAcesso
{
    public function acessoRestrito(): bool
    {
        return $this->nivel_acesso !== NivelAcesso::Publico || (bool) ($this->segredo_justica ?? false);
    }

    public function visivelPara(User $usuario): bool
    {
        if (! $this->acessoRestrito()) {
            return true;
        }

        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            return true;
        }

        if ($this->responsaveis()->whereKey($usuario->id)->exists()) {
            return true;
        }

        $segredo = (bool) ($this->segredo_justica ?? false);

        return ! $segredo
            && $this->nivel_acesso === NivelAcesso::Equipe
            && $this->equipe_id !== null
            && Equipe::query()->whereKey($this->equipe_id)->whereHas('usuarios', fn ($membros) => $membros->whereKey($usuario->id))->exists();
    }
}
