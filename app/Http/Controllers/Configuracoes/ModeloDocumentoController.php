<?php

namespace App\Http\Controllers\Configuracoes;

use App\Exceptions\OneDriveException;
use App\Http\Controllers\Controller;
use App\Models\ModeloDocumento;
use App\Services\OneDrive;
use App\Support\TagsDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modelos de contrato e procuração. O .docx é enviado para a pasta de modelos do OneDrive,
 * onde pode ser editado no Word Online. Os campos ficam entre chaves, como ${cliente.nome}.
 */
class ModeloDocumentoController extends Controller
{
    public function __construct(private OneDrive $onedrive) {}

    public function index(): View
    {
        return view('configuracoes.modelos-documento', [
            'modelos' => ModeloDocumento::query()->orderBy('nome')->get(),
            'campos' => TagsDocumento::catalogo(),
            'pastaConfigurada' => $this->pastaDeModelos() !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:contrato,procuracao,hipossuficiencia,residencia'],
            'arquivo' => ['required', 'file', 'mimes:docx', 'max:4096'],
        ]);

        $pasta = $this->pastaDeModelos();

        if ($pasta === null) {
            return back()->withErrors(['arquivo' => 'Escolha a pasta de modelos do OneDrive em Integrações antes de enviar.'])->withInput();
        }

        $nomeArquivo = $dados['nome'].'.docx';

        try {
            $item = $this->onedrive->enviarArquivo($pasta, $nomeArquivo, (string) file_get_contents($request->file('arquivo')->getRealPath()));
        } catch (OneDriveException $erro) {
            return back()->withErrors(['arquivo' => $erro->getMessage()])->withInput();
        }

        ModeloDocumento::query()->create([
            'nome' => $dados['nome'],
            'tipo' => $dados['tipo'],
            'item_onedrive_id' => $item['id'],
            'nome_arquivo' => $nomeArquivo,
            'ativo' => true,
            'criado_por' => $request->user()->id,
        ]);

        return redirect()->route('configuracoes.modelos-documento.index')->with('status', 'Modelo enviado para a pasta de modelos do OneDrive.');
    }

    /**
     * Pasta de modelos do OneDrive, ou nulo se o OneDrive não estiver conectado ou sem pasta escolhida.
     */
    /**
     * Tela do modelo: campos (tags) por módulo, arquivo atual para baixar e envio de uma versão editada.
     * O arquivo é o .docx original, então o timbre e a paginação ficam como foram criados.
     */
    public function mostrar(ModeloDocumento $modelo): View
    {
        return view('configuracoes.modelo-documento', [
            'modelo' => $modelo,
            'camposPorModulo' => TagsDocumento::catalogoPorModulo(),
        ]);
    }

    /**
     * Baixa o .docx atual do modelo (para editar no Word e voltar com a versão nova).
     */
    public function baixar(ModeloDocumento $modelo): Response
    {
        try {
            $conteudo = $this->onedrive->baixar($modelo->item_onedrive_id);
        } catch (OneDriveException $erro) {
            return back()->withErrors(['arquivo' => $erro->getMessage()]);
        }

        return response($conteudo, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$modelo->nome_arquivo.'"',
        ]);
    }

    /**
     * Substitui o arquivo do modelo por uma versão editada (.docx). O nome do modelo e o tipo não mudam.
     */
    public function substituirArquivo(Request $request, ModeloDocumento $modelo): RedirectResponse
    {
        $dados = $request->validate([
            'arquivo' => ['required', 'file', 'mimes:docx', 'max:4096'],
        ], ['arquivo.mimes' => 'Envie o modelo em .docx.']);

        $pasta = $this->pastaDeModelos();

        if ($pasta === null) {
            return back()->withErrors(['arquivo' => 'Escolha a pasta de modelos do OneDrive em Integrações antes de enviar.']);
        }

        try {
            $item = $this->onedrive->enviarArquivo($pasta, $modelo->nome_arquivo, (string) file_get_contents($dados['arquivo']->getRealPath()));
        } catch (OneDriveException $erro) {
            return back()->withErrors(['arquivo' => $erro->getMessage()]);
        }

        $modelo->update(['item_onedrive_id' => $item['id']]);

        return back()->with('status', 'Versão nova do modelo "'.$modelo->nome.'" salva. O timbre é o do arquivo enviado.');
    }

    private function pastaDeModelos(): ?string
    {
        try {
            $pasta = $this->onedrive->conexao()->modelos_item_id;
        } catch (OneDriveException) {
            return null;
        }

        return filled($pasta) ? (string) $pasta : null;
    }

    public function alternar(ModeloDocumento $modelo): RedirectResponse
    {
        $modelo->update(['ativo' => ! $modelo->ativo]);

        return back()->with('status', $modelo->ativo ? 'Modelo ativado.' : 'Modelo desativado.');
    }
}
