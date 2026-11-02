<?php

namespace App\Services;

use App\Enums\OrigemContato;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\ContatoEmail;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ficha de cadastro do usuário: um contato vinculado, com as mesmas abas da ficha de contato
 * (especificação 8.7 e 8.6). Criada na primeira vez que a ficha é aberta ou o usuário é cadastrado.
 */
class FichaDoUsuario
{
    public function garantir(User $usuario): Contato
    {
        $existente = $usuario->contato_id ? Contato::query()->find($usuario->contato_id) : null;

        if ($existente !== null) {
            return $existente;
        }

        return DB::transaction(function () use ($usuario): Contato {
            $contato = Contato::query()->create([
                'tipo_pessoa' => TipoPessoa::Fisica,
                'perfil' => PerfilContato::Contato,
                'nome' => $usuario->name,
                'origem' => OrigemContato::Manual,
                'ativo' => true,
            ]);

            ContatoEmail::query()->create(['contato_id' => $contato->id, 'email' => $usuario->email, 'principal' => true]);

            $usuario->forceFill(['contato_id' => $contato->id])->save();

            return $contato;
        });
    }
}
