<?php

namespace App\Http\Controllers;

use App\Exceptions\OneDriveException;
use App\Models\ConexaoOneDrive;
use App\Services\AcessoArquivos;
use App\Services\OneDrive;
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
