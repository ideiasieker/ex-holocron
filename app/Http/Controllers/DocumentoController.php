<?php

namespace App\Http\Controllers;

use App\Exceptions\OneDriveException;
use App\Models\ConexaoOneDrive;
use App\Services\AcessoArquivos;
use App\Services\OneDrive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Documentos › Contratos, Procurações e Modelos (G1). Os arquivos ficam no
 * OneDrive (D02): estas telas buscam pelo nome nas pastas que o usuário vê
 * (D60) e abrem no explorador de Arquivos, sem cadastro duplicado. Modelos
 * ficam em DOCUMENTOS/MODELOS da raiz, só para administradores (especificação
 * 8.1). Criador de Peças, Jurisprudência e IA são de fase posterior.
 */
class DocumentoController extends Controller
{
    /**
     * @var array<string, array{titulo: string, termo: string, modulo: string}>
     */
    private const TIPOS = [
        'contratos' => ['titulo' => 'Contratos', 'termo' => 'contrato', 'modulo' => 'contratos.acessar'],
        'procuracoes' => ['titulo' => 'Procurações', 'termo' => 'procura', 'modulo' => 'procuracoes.acessar'],
    ];

    public function __construct(private OneDrive $onedrive, private AcessoArquivos $acesso) {}

    public function lista(Request $request, string $tipo): View
    {
        abort_unless(isset(self::TIPOS[$tipo]), 404);
        Gate::authorize(self::TIPOS[$tipo]['modulo']);
        $usuario = $request->user();
        $arquivos = [];
        $erro = null;
        $raiz = $this->acesso->raiz();

        if ($raiz !== null) {
            try {
                // Quem vê tudo busca na raiz; os demais, em cada pasta de entrada.
                $pastas = $this->acesso->veTudo($usuario) ? [$raiz] : array_keys($this->acesso->pastasDoUsuario($usuario));

                foreach ($pastas as $pasta) {
                    $arquivos = [...$arquivos, ...$this->onedrive->buscar($pasta, self::TIPOS[$tipo]['termo'])];
                }

                $ocultas = $this->acesso->ocultas($usuario);
                $arquivos = array_values(array_filter($arquivos, fn (array $item): bool => ! isset($ocultas[$item['parentReference']['id'] ?? ''])));
                usort($arquivos, fn (array $a, array $b): int => ($b['lastModifiedDateTime'] ?? '') <=> ($a['lastModifiedDateTime'] ?? ''));
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('documentos.lista', ['titulo' => self::TIPOS[$tipo]['titulo'], 'arquivos' => $arquivos, 'erro' => $erro, 'conectado' => $raiz !== null]);
    }

    public function modelos(): View
    {
        Gate::authorize('modelos.acessar');
        abort_unless($this->acesso->veTudo(auth()->user()), 403, 'Modelos são área dos administradores.');

        $pasta = null;
        $erro = null;
        $raiz = $this->acesso->raiz();

        $escolhida = ConexaoOneDrive::atual()?->modelos_item_id;

        if ($raiz !== null) {
            try {
                // Pasta escolhida em Configurações › OneDrive; sem ela, DOCUMENTOS › MODELOS da raiz.
                if ($escolhida !== null) {
                    $pasta = ['id' => $escolhida];
                } else {
                    $documentos = $this->onedrive->filhoPorNome($raiz, 'DOCUMENTOS');
                    $pasta = $documentos ? $this->onedrive->filhoPorNome($documentos['id'], 'MODELOS') : null;
                }
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('documentos.modelos', ['pasta' => $pasta, 'erro' => $erro, 'conectado' => $raiz !== null]);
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
