<?php

namespace App\Console\Commands;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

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
    /** Perfis do Astrea que são advogados ou coordenadores do escritório. */
    private const PERFIS_DO_ESCRITORIO = ['Coordenador', 'Advogado com autonomia', 'Advogado restrito'];

    public function handle(): int
    {
        $pasta = rtrim($this->argument('pasta'), '/\\');
        $usuarios = $this->ler($pasta.DIRECTORY_SEPARATOR.'Usuário.csv');

        if ($usuarios === []) {
            $this->error("Não achei usuários em {$pasta}.");

            return self::FAILURE;
        }

        $codigos = array_flip(array_filter(array_column($usuarios, 'Contato')));
        $nomes = [];

        foreach ($this->ler($pasta.DIRECTORY_SEPARATOR.'Contatos.csv', fn (array $linha): bool => isset($codigos[$linha['Código'] ?? ''])) as $contato) {
            $nomes[$contato['Código']] = trim($contato['Nome']);
        }

        $linhas = [];
        $novos = [];

        foreach ($usuarios as $linha) {
            $email = mb_strtolower(trim($linha['Login'] ?? ''));
            $nome = ($nomes[$linha['Contato'] ?? ''] ?? '') ?: trim($linha['Apelido'] ?? '') ?: $email;

            // Cliente com acesso ao portal também aparece em Usuário.csv: não é usuário do escritório.
            if (! $this->eUsuarioDoEscritorio($linha)) {
                $linhas[] = [$nome, $email, '—', '—', 'não é usuário do escritório (cliente ou outro tipo), pulado'];

                continue;
            }

            $perfil = $this->perfil($linha);
            $ativo = ($linha['Status'] ?? 'Ativo') !== 'Inativo';
            $existe = $email !== '' && User::query()->whereRaw('lower(email) = ?', [$email])->exists();

            $situacao = match (true) {
                $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'sem e-mail válido, pulado',
                $existe => 'já existe, mantido',
                default => 'novo',
            };

            if ($situacao === 'novo') {
                $novos[$email] = ['name' => $nome, 'email' => $email, 'perfil' => $perfil, 'ativo' => $ativo];
            }

            $linhas[] = [$nome, $email, $perfil->rotulo(), $ativo ? 'Ativo' : 'Inativo', $situacao];
        }

        $this->table(['Nome', 'E-mail', 'Perfil', 'Situação no Astrea', 'No Holocron'], $linhas);

        if ($this->option('simular') || $novos === []) {
            $this->info($novos === [] ? 'Nenhum usuário novo.' : count($novos).' usuários seriam criados.');

            return self::SUCCESS;
        }

        $senha = (string) $this->secret('Senha padrão (mínimo de 8 caracteres, uma maiúscula e um caractere especial)');
        $validacao = Validator::make(['senha' => $senha], ['senha' => ['required', Password::defaults()]]);

        if ($validacao->fails()) {
            $this->error($validacao->errors()->first('senha'));

            return self::FAILURE;
        }

        if ($senha !== (string) $this->secret('Repita a senha')) {
            $this->error('As senhas não conferem.');

            return self::FAILURE;
        }

        foreach ($novos as $dados) {
            User::create([...$dados, 'password' => $senha]);
        }

        $this->info(count($novos).' usuários criados. No primeiro acesso, cada um cadastra o autenticador (2FA) e pode trocar a senha em Segurança da conta.');

        return self::SUCCESS;
    }

    /**
     * Perfil do Astrea no Holocron. Ajustes finos ficam em Configurações › Usuários.
     *
     * @param  array<string, string>  $linha
     */
    private function perfil(array $linha): Perfil
    {
        if (($linha['Administrador'] ?? '') === 'Sim') {
            return Perfil::Administrador;
        }

        return ($linha['Perfil'] ?? '') === 'Coordenador' ? Perfil::AdvogadoPrincipal : Perfil::Advogado;
    }

    /**
     * Só entra quem é do tipo Usuário e tem um dos perfis do escritório.
     * Clientes com login no portal (tipo Cliente ou perfil desconhecido) ficam de fora.
     *
     * @param  array<string, string>  $linha
     */
    private function eUsuarioDoEscritorio(array $linha): bool
    {
        $tipo = $linha['Tipo'] ?? 'Usuário';

        return $tipo === 'Usuário' && in_array($linha['Perfil'] ?? '', self::PERFIS_DO_ESCRITORIO, true);
    }

    /**
     * @param  (callable(array<string, string>): bool)|null  $filtro
     * @return list<array<string, string>>
     */
    private function ler(string $caminho, ?callable $filtro = null): array
    {
        if (! is_file($caminho) || filesize($caminho) <= 1) {
            return [];
        }

        $handle = fopen($caminho, 'r') ?: throw new RuntimeException("Não abriu {$caminho}.");
        $cabecalho = fgetcsv($handle, 0, ',', '"', '');
        $cabecalho[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecalho[0]);
        $total = count($cabecalho);
        $linhas = [];

        while (($valores = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($valores === [null]) {
                continue;
            }

            $linha = array_combine($cabecalho, array_slice(array_pad(array_map(fn (?string $valor): string => (string) $valor, $valores), $total, ''), 0, $total));

            if ($filtro === null || $filtro($linha)) {
                $linhas[] = $linha;
            }
        }

        fclose($handle);

        return $linhas;
    }
}
