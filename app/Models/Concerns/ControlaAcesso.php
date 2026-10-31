<?php

namespace App\Models\Concerns;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Models\Equipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
    /**
     * A mesma regra de visivelPara(), na consulta: a lista pagina só o que o
     * usuário pode ver.
     *
     * @param  Builder<static>  $query
     */
    public function scopeVisiveisPara(Builder $query, User $usuario): void
    {
        if (in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            return;
        }

        $temSegredo = in_array('segredo_justica', $this->getFillable(), true);
        $equipes = DB::table('equipe_usuario')->where('usuario_id', $usuario->id)->pluck('equipe_id')->all();

        $query->where(function (Builder $visiveis) use ($usuario, $temSegredo, $equipes): void {
            $visiveis->where(function (Builder $publicos) use ($temSegredo): void {
                $publicos->where('nivel_acesso', NivelAcesso::Publico);

                if ($temSegredo) {
                    $publicos->where('segredo_justica', false);
                }
            })
                ->orWhereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id))
                ->orWhere(function (Builder $daEquipe) use ($temSegredo, $equipes): void {
                    $daEquipe->where('nivel_acesso', NivelAcesso::Equipe)->whereIn('equipe_id', $equipes);

                    if ($temSegredo) {
                        $daEquipe->where('segredo_justica', false);
                    }
                });
        });
    }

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
