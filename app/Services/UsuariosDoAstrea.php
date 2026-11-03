<?php

namespace App\Services;

use App\Enums\Perfil;
use App\Models\User;
use FilesystemIterator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Usuários do escritório no backup do Astrea (Usuário.csv e Contatos.csv). Quem já existe
 * (mesmo e-mail) não é alterado. Usado pelo comando astrea:usuarios e pela tela de Importação.
 */
class UsuariosDoAstrea
{
    /** Perfis do Astrea que são advogados ou coordenadores do escritório. */
    private const PERFIS_DO_ESCRITORIO = ['Coordenador', 'Advogado com autonomia', 'Advogado restrito'];

    /**
     * Acha a pasta com Usuário.csv dentro de um zip do backup total e extrai só o necessário.
     * Retorna null se o zip não traz Usuário.csv.
     */
    public function extrairDoZip(string $caminhoZip, string $destino): ?string
    {
        $zip = new ZipArchive;
        if ($zip->open($caminhoZip) !== true) {
            throw new RuntimeException('Não consegui abrir o zip do backup total.');
        }

        // Os CSVs podem estar na raiz do zip ou dentro de uma pasta: extrai pelo nome base.
        $entradas = [];
        for ($indice = 0; $indice < $zip->numFiles; $indice++) {
            $nome = $zip->getNameIndex($indice);
            if (in_array(basename($nome), ['Usuário.csv', 'Contatos.csv'], true)) {
                $entradas[] = $nome;
            }
        }

        if ($entradas !== []) {
            $zip->extractTo($destino, $entradas);
        }
        $zip->close();

        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($destino, FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $arquivo) {
            if ($arquivo->getFilename() === 'Usuário.csv') {
                return $arquivo->getPath();
            }
        }

        return null;
    }

    /**
     * Lista o que seria criado, sem gravar nada.
     *
     * @return array{linhas: list<list<string>>, novos: array<string, array{name: string, email: string, perfil: Perfil, ativo: bool}>}
     */
    public function planejar(string $pasta): array
    {
        $pasta = rtrim($pasta, '/\\');
        $usuarios = $this->ler($pasta.DIRECTORY_SEPARATOR.'Usuário.csv');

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

        return ['linhas' => $linhas, 'novos' => $novos];
    }

    /**
     * Valida a senha padrão (mesmas regras de senha do sistema).
     *
     * @return list<string> mensagens de erro (vazio quando válida)
     */
    public function errosDaSenha(string $senha): array
    {
        $validacao = Validator::make(['senha' => $senha], ['senha' => ['required', Password::defaults()]]);

        return $validacao->fails() ? $validacao->errors()->all() : [];
    }

    /**
     * Cria os usuários novos com a senha padrão. Retorna quantos foram criados.
     *
     * @param  array<string, array{name: string, email: string, perfil: Perfil, ativo: bool}>  $novos
     */
    public function criar(array $novos, string $senha): int
    {
        $criados = 0;

        foreach ($novos as $dados) {
            // Confere de novo no momento de gravar, inclusive usuários removidos (o e-mail continua reservado no banco).
            // Quem foi removido pelo administrador não é recriado pela importação.
            if (User::withTrashed()->whereRaw('lower(email) = ?', [mb_strtolower($dados['email'])])->exists()) {
                continue;
            }

            User::create([...$dados, 'password' => $senha]);
            $criados++;
        }

        return $criados;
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
