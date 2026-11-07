<?php

namespace App\Services;

use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Anexos de tarefa no OneDrive: ficam em "Tarefa {id}/Anexos", dentro da pasta do processo da tarefa.
 * A pasta é criada na primeira vez que alguém anexa algo.
 */
class AnexosDaTarefa
{
    public function __construct(private OneDrive $onedrive, private PastasOneDrive $pastas) {}

    /**
     * @return list<array{id: string, nome: string, tamanho: int, url: string}>
     */
    public function listar(Tarefa $tarefa): array
    {
        $pasta = $this->pastaDeAnexos($tarefa, criar: false);

        if ($pasta === null) {
            return [];
        }

        return collect($this->onedrive->filhos($pasta))
            ->reject(fn (array $item): bool => isset($item['folder']))
            ->map(fn (array $item): array => [
                'id' => (string) $item['id'],
                'nome' => (string) $item['name'],
                'tamanho' => (int) ($item['size'] ?? 0),
                'url' => (string) ($item['webUrl'] ?? ''),
            ])
            ->values()
            ->all();
    }

    public function enviar(Tarefa $tarefa, UploadedFile $arquivo, User $autor): string
    {
        $pasta = $this->pastaDeAnexos($tarefa, criar: true);
        $nome = $this->nomeSeguro($arquivo->getClientOriginalName());

        $this->onedrive->enviarArquivo($pasta, $nome, File::get($arquivo->getRealPath()));

        return $nome;
    }

    /**
     * Anexa um arquivo que já está no OneDrive, copiando-o para a pasta de anexos da tarefa.
     * Quem não vê tudo só anexa arquivos de pastas que pode ver.
     */
    public function copiarExistente(Tarefa $tarefa, string $itemId, User $usuario, AcessoArquivos $acesso): string
    {
        $dados = $this->onedrive->dados($itemId);

        if (isset($dados['folder'])) {
            throw new RuntimeException('"'.$dados['name'].'" é uma pasta, não um arquivo.');
        }

        $pastaPai = $dados['parentReference']['id'] ?? null;

        if (! $acesso->veTudo($usuario) && ($pastaPai === null || $acesso->caminho($usuario, $pastaPai) === null)) {
            throw new RuntimeException('Você não tem acesso ao arquivo "'.$dados['name'].'".');
        }

        $pasta = $this->pastaDeAnexos($tarefa, criar: true);
        $this->onedrive->copiar($itemId, $pasta);

        return (string) $dados['name'];
    }

    private function pastaDeAnexos(Tarefa $tarefa, bool $criar): ?string
    {
        $processo = $tarefa->processo;

        if ($processo === null) {
            if ($criar) {
                throw new RuntimeException('Esta tarefa não está ligada a um processo, então não tem pasta de anexos.');
            }

            return null;
        }

        $raizDoProcesso = $this->pastas->pastaDoProcesso($processo)->item_id;
        $pastaDaTarefa = $criar
            ? $this->onedrive->garantirPasta($raizDoProcesso, 'Tarefa '.$tarefa->id)
            : $this->onedrive->filhoPorNome($raizDoProcesso, 'Tarefa '.$tarefa->id);

        if ($pastaDaTarefa === null) {
            return null;
        }

        $anexos = $criar
            ? $this->onedrive->garantirPasta($pastaDaTarefa['id'], 'Anexos')
            : $this->onedrive->filhoPorNome($pastaDaTarefa['id'], 'Anexos');

        return $anexos['id'] ?? null;
    }

    private function nomeSeguro(string $nome): string
    {
        $limpo = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|', '#', '%', '&', '{', '}', '~'], '_', trim($nome)) ?: 'arquivo';

        return mb_substr($limpo, 0, 180);
    }
}
