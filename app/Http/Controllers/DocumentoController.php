<?php

namespace App\Http\Controllers;

use App\Exceptions\OneDriveException;
use App\Models\ConexaoOneDrive;
use App\Services\AcessoArquivos;
use App\Services\OneDrive;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Documentos › Modelos (só administradores) e telas das funções de fase posterior.
 * Modelos ficam em DOCUMENTOS/MODELOS da raiz do OneDrive (especificação 8.1).
 * Os contratos gerados ficam no menu Documentos › Gerador (ContratoController).
 */
class DocumentoController extends Controller
{
    public function __construct(private OneDrive $onedrive, private AcessoArquivos $acesso) {}

    public function modelos(): View
    {
        Gate::authorize('modelos.acessar');
        abort_unless($this->acesso->veTudo(auth()->user()), 403, 'Modelos são área dos administradores.');

        $pasta = null;
        $erro = null;
        $raiz = $this->acesso->raiz();

        if ($raiz !== null) {
            try {
                $pasta = $this->pastaDeModelos($raiz);
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('documentos.modelos', ['pasta' => $pasta, 'erro' => $erro, 'conectado' => $raiz !== null]);
    }

    /**
     * Itens de uma pasta de modelos (a própria pasta de modelos ou uma subpasta dela), para o explorador
     * da tela, sem recarregar a página. Só administradores.
     */
    public function modelosItens(Request $request): JsonResponse
    {
        Gate::authorize('modelos.acessar');
        abort_unless($this->acesso->veTudo($request->user()), 403);

        $raiz = $this->acesso->raiz();
        abort_if($raiz === null, 422);

        try {
            $modelos = $this->pastaDeModelos($raiz);
            abort_if($modelos === null, 404);

            $pasta = (string) $request->query('pasta', $modelos['id']);
            abort_unless($pasta === $modelos['id'] || $this->onedrive->dentroDe($pasta, $modelos['id']), 404);

            $itens = $this->acesso->itens($request->user(), $pasta);
        } catch (OneDriveException $falha) {
            return response()->json(['erro' => $falha->getMessage()], 422);
        }

        $linhas = array_map(fn (array $item): array => [
            'id' => $item['id'],
            'nome' => $item['name'],
            'pasta' => isset($item['folder']),
            'tamanho' => $item['size'] ?? null,
            'modificado' => $item['lastModifiedDateTime'] ?? null,
            'abrir' => isset($item['folder']) ? null : route('arquivos.abrir', ['item' => $item['id']]),
            'baixar' => isset($item['folder']) ? null : route('arquivos.baixar', ['item' => $item['id']]),
        ], $itens);

        // Pastas primeiro, depois por nome.
        usort($linhas, fn (array $a, array $b): int => [! $a['pasta'], mb_strtolower($a['nome'])] <=> [! $b['pasta'], mb_strtolower($b['nome'])]);

        return response()->json($linhas);
    }

    /**
     * Pasta escolhida em Configurações › OneDrive; sem ela, DOCUMENTOS › MODELOS da raiz.
     *
     * @return array{id: string}|null
     */
    private function pastaDeModelos(string $raiz): ?array
    {
        $escolhida = ConexaoOneDrive::atual()?->modelos_item_id;

        if ($escolhida !== null) {
            return ['id' => $escolhida];
        }

        $documentos = $this->onedrive->filhoPorNome($raiz, 'DOCUMENTOS');

        return $documentos ? $this->onedrive->filhoPorNome($documentos['id'], 'MODELOS') : null;
    }

    public function posterior(string $item): View
    {
        $textos = [
            'criador-de-pecas' => ['Criador de Peças', 'Monta petições a partir dos modelos, com os campos do escritório, do cliente e do processo preenchidos.'],
            'jurisprudencia' => ['Jurisprudência', 'Pesquisa e guarda de decisões para usar nas peças, ligadas aos processos.'],
            'inteligencia-artificial' => ['Inteligência Artificial', 'Leitura de publicações com sugestão de prazos e tarefas. A IA sugere; uma pessoa confirma (D15).'],
        ];
        abort_unless(isset($textos[$item]), 404);

        return view('documentos.posterior', ['titulo' => $textos[$item][0], 'texto' => $textos[$item][1]]);
    }
}
