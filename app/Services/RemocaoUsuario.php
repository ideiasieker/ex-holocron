<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

/**
 * Remove um usuário (exclusão lógica). Tudo o que estiver ligado à conta dele (responsável, criador,
 * participante, etc.) é transferido para o advogado principal antes. Só administradores removem.
 */
class RemocaoUsuario
{
    /**
     * @return array{transferidos: int, tabelas: list<string>}
     */
    public function remover(User $usuario, User $autor, string $motivo): array
    {
        if (! $autor->eAdministrador()) {
            throw new LogicException('Só administradores removem usuários.');
        }

        if ($usuario->is($autor)) {
            throw new LogicException('Você não pode remover a sua própria conta.');
        }

        $principal = User::query()
            ->where('perfil', Perfil::AdvogadoPrincipal)
            ->where('ativo', true)
            ->whereKeyNot($usuario->id)
            ->orderBy('id')
            ->first();

        return DB::transaction(function () use ($usuario, $principal, $motivo): array {
            $ligacoes = $this->ligacoesDo($usuario->id);

            if ($ligacoes !== [] && $principal === null) {
                throw new LogicException('Há itens ligados a este usuário, mas não existe advogado principal ativo para recebê-los.');
            }

            $transferidos = 0;
            $tabelas = [];

            foreach ($ligacoes as [$tabela, $coluna]) {
                $linhas = DB::table($tabela)->where($coluna, $usuario->id)->get();

                foreach ($linhas as $linha) {
                    try {
                        DB::table($tabela)->where('id', $linha->id)->update([$coluna => $principal->id]);
                        $transferidos++;
                    } catch (QueryException) {
                        // Vínculo que já existe para o principal (chave única): o do usuário sai.
                        DB::table($tabela)->where('id', $linha->id)->delete();
                    }
                }

                if ($linhas->isNotEmpty()) {
                    $tabelas[] = $tabela.'.'.$coluna;
                }
            }

            $usuario->excluir($motivo);

            return ['transferidos' => $transferidos, 'tabelas' => array_values(array_unique($tabelas))];
        });
    }

    /**
     * Pares [tabela, coluna] de chaves estrangeiras que apontam para users (exceto a própria tabela de usuários).
     *
     * @return list<array{0: string, 1: string}>
     */
    private function ligacoesDo(int $usuarioId): array
    {
        $ligacoes = [];

        foreach (Schema::getTables() as $tabela) {
            $nome = $tabela['name'];

            if ($nome === 'users' || in_array($nome, ['migrations', 'jobs', 'failed_jobs', 'sessions', 'cache', 'cache_locks'], true)) {
                continue;
            }

            foreach (Schema::getForeignKeys($nome) as $fk) {
                if ($fk['foreign_table'] !== 'users') {
                    continue;
                }

                $coluna = $fk['columns'][0];
                $possui = DB::table($nome)->where($coluna, $usuarioId)->exists();

                if ($possui) {
                    $ligacoes[] = [$nome, $coluna];
                }
            }
        }

        return $ligacoes;
    }
}
