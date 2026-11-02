<?php

namespace App\Console\Commands;

use App\Services\UsuariosDoAstrea;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Cria no Holocron os usuários do backup do Astrea, com uma senha padrão
 * digitada na hora (não fica em arquivo nem no histórico). Rodar antes do
 * astrea:importar: assim processos, tarefas e agenda ficam com os mesmos
 * responsáveis de lá. Quem já existe (mesmo e-mail) não é alterado.
 */
#[Signature('astrea:usuarios {pasta : Pasta do backup total, com Usuário.csv e Contatos.csv} {--simular : Só mostra o que seria criado}')]
#[Description('Cria os usuários do Astrea com uma senha padrão; o 2FA é cadastrado no primeiro acesso')]
class CriarUsuariosAstrea extends Command
{
    public function handle(UsuariosDoAstrea $usuarios): int
    {
        $pasta = $this->argument('pasta');
        $plano = $usuarios->planejar($pasta);

        if ($plano['linhas'] === []) {
            $this->error("Não achei usuários em {$pasta}.");

            return self::FAILURE;
        }

        $this->table(['Nome', 'E-mail', 'Perfil', 'Situação no Astrea', 'No Holocron'], $plano['linhas']);

        if ($this->option('simular') || $plano['novos'] === []) {
            $this->info($plano['novos'] === [] ? 'Nenhum usuário novo.' : count($plano['novos']).' usuários seriam criados.');

            return self::SUCCESS;
        }

        $senha = (string) $this->secret('Senha padrão (mínimo de 8 caracteres, uma maiúscula e um caractere especial)');
        $erros = $usuarios->errosDaSenha($senha);

        if ($erros !== []) {
            $this->error($erros[0]);

            return self::FAILURE;
        }

        if ($senha !== (string) $this->secret('Repita a senha')) {
            $this->error('As senhas não conferem.');

            return self::FAILURE;
        }

        $criados = $usuarios->criar($plano['novos'], $senha);

        $this->info($criados.' usuários criados. No primeiro acesso, cada um cadastra o autenticador (2FA) e pode trocar a senha em Segurança da conta.');

        return self::SUCCESS;
    }
}
