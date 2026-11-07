<?php

namespace App\Http\Controllers;

use App\Models\Etiqueta;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\AnexosDaTarefa;
use App\Services\ExclusoesDefinitivas;
use App\Services\Tarefas;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * Ações da tarefa: marcar feita, voltar a pendente, concluir, reabrir
 * e comentar (núcleo D-44 a D-53; D44). Quem pode cada uma
 * é conferido no serviço App\Services\Tarefas.
 */
class TarefaAcaoController extends Controller
{
    public function __construct(private Tarefas $tarefas) {}

    public function feita(Request $request, Tarefa $tarefa): RedirectResponse
    {
        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->marcarFeita($tarefa, $request->user()), 'Tarefa marcada como feita. Administradores e advogados principais foram avisados para conferir.');
    }

    public function pendente(Request $request, Tarefa $tarefa): RedirectResponse
    {
        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->voltarParaPendente($tarefa, $request->user()), 'Tarefa voltou a pendente.');
    }

    /**
     * Ao concluir, a ficha abre perguntando se deve criar a próxima tarefa (núcleo D-46),
     * inclusive quando a conclusão veio do quadro.
     */
    public function concluir(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $concluiu = false;

        $resposta = $this->executar($request->user(), $tarefa, function () use ($tarefa, $request, &$concluiu): void {
            $this->tarefas->concluir($tarefa, $request->user());
            $concluiu = true;
        }, 'Tarefa concluída.');

        if (! $concluiu) {
            return $resposta;
        }

        return redirect()->route('tarefas.show', $tarefa)
            ->with('status', 'Tarefa concluída.')
            ->with('sugerir_proxima', true);
    }

    public function reabrir(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $motivo = $this->motivo($request, 'reabrir');

        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->reabrir($tarefa, $request->user(), $motivo), 'Tarefa reaberta.');
    }

    /**
     * Anexa um arquivo à tarefa: vai para a pasta "Tarefa {id}/Anexos" no OneDrive.
     */
    public function anexar(Request $request, Tarefa $tarefa, AnexosDaTarefa $anexos): RedirectResponse
    {
        $dados = $request->validateWithBag('anexo', [
            'arquivo' => ['required', 'file', 'max:4096'],
        ], ['arquivo.required' => 'Escolha o arquivo.', 'arquivo.max' => 'O arquivo passa do limite de 4 MB.']);

        try {
            $nome = $anexos->enviar($tarefa, $dados['arquivo'], $request->user());
        } catch (\Throwable $erro) {
            return back()->withErrors(['arquivo' => $erro->getMessage()], 'anexo');
        }

        return back()->with('status', 'Anexo "'.$nome.'" enviado para o OneDrive.');
    }

    public function anexarDoOneDrive(Request $request, Tarefa $tarefa, AnexosDaTarefa $anexos, AcessoArquivos $acesso): RedirectResponse
    {
        $dados = $request->validateWithBag('anexo', [
            'anexos_onedrive' => ['required', 'array', 'min:1'],
            'anexos_onedrive.*' => ['required', 'string', 'max:255'],
        ], ['anexos_onedrive.required' => 'Escolha ao menos um arquivo do OneDrive.']);

        $nomes = [];

        try {
            foreach (array_unique($dados['anexos_onedrive']) as $itemId) {
                $nomes[] = $anexos->copiarExistente($tarefa, $itemId, $request->user(), $acesso);
            }
        } catch (\Throwable $erro) {
            return back()->withErrors(['anexos_onedrive' => $erro->getMessage()], 'anexo');
        }

        return back()->with('status', 'Anexado do OneDrive: '.implode(', ', $nomes).'.');
    }

    public function comentar(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $dados = $request->validateWithBag('comentario', [
            'texto' => ['required', 'string', 'max:5000'],
            'resposta_a_id' => ['nullable', 'integer', Rule::exists('tarefa_comentarios', 'id')->where('tarefa_id', $tarefa->id)],
        ], ['texto.required' => 'Escreva o comentário.']);

        return $this->executar(
            $request->user(),
            $tarefa,
            fn () => $this->tarefas->comentar($tarefa, $request->user(), $dados['texto'], isset($dados['resposta_a_id']) ? (int) $dados['resposta_a_id'] : null),
            'Comentário publicado.',
        );
    }

    /**
     * Troca os responsáveis pela lista marcada (pelo menos um, núcleo D-42).
     */
    public function responsaveis(Request $request, Tarefa $tarefa): RedirectResponse
    {
        Gate::authorize('tarefas.editar');

        $dados = $request->validateWithBag('acao', [
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')],
        ], ['responsaveis.required' => 'Escolha pelo menos um responsável.', 'responsaveis.min' => 'Escolha pelo menos um responsável.']);

        return $this->executar(
            $request->user(),
            $tarefa,
            fn () => $this->tarefas->atualizar($tarefa, [], array_map('intval', $dados['responsaveis'])),
            'Responsáveis atualizados.',
        );
    }

    /**
     * Etiquetas da tarefa: adiciona ou retira as já cadastradas.
     */
    public function etiquetas(Request $request, Tarefa $tarefa): RedirectResponse
    {
        Gate::authorize('tarefas.editar');

        return $this->executar(
            $request->user(),
            $tarefa,
            fn () => Etiqueta::sincronizar($tarefa, $request),
            'Etiquetas atualizadas.',
        );
    }

    /**
     * Reagenda a data devida: hoje, amanhã, próxima segunda ou uma data escolhida.
     */
    public function reagendar(Request $request, Tarefa $tarefa): RedirectResponse
    {
        Gate::authorize('tarefas.editar');

        $dados = $request->validateWithBag('acao', [
            'opcao' => ['required', Rule::in(['hoje', 'amanha', 'proxima_segunda', 'data'])],
            'data' => ['required_if:opcao,data', 'nullable', 'date_format:Y-m-d'],
        ], ['opcao.required' => 'Escolha uma opção de data.', 'data.required_if' => 'Escolha a data.']);

        $data = match ($dados['opcao']) {
            'hoje' => today(),
            'amanha' => today()->addDay(),
            'proxima_segunda' => today()->next(CarbonInterface::MONDAY),
            default => Carbon::createFromFormat('Y-m-d', $dados['data'])->startOfDay(),
        };

        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->reagendar($tarefa, $data), 'Data da tarefa alterada.');
    }

    /**
     * Exclusão definitiva pela lixeira, só administrador, com motivo. Passa pelo mesmo pedido e aprovação
     * de exclusão definitiva (solicitacoes_exclusao), decididos pelo próprio administrador.
     */
    public function excluirDefinitivamente(Request $request, Tarefa $tarefa, ExclusoesDefinitivas $exclusoes): RedirectResponse
    {
        Gate::authorize('aprovar-exclusao-definitiva');

        $motivo = $this->motivo($request, 'excluir definitivamente');
        $usuario = $request->user();

        return $this->executar($usuario, $tarefa, function () use ($tarefa, $motivo, $usuario, $exclusoes): void {
            $solicitacao = $exclusoes->solicitar($tarefa, $motivo, $usuario);
            $exclusoes->decidir($solicitacao, true, $usuario, $motivo);
        }, 'Tarefa excluída definitivamente.');
    }

    private function motivo(Request $request, string $acao): string
    {
        return $request->validateWithBag('acao', [
            'motivo' => ['required', 'string', 'max:500'],
        ], ['motivo.required' => "Informe o motivo para {$acao}."])['motivo'];
    }

    private function executar(User $usuario, Tarefa $tarefa, Closure $acao, string $mensagem): RedirectResponse
    {
        if (! $tarefa->visivelPara($usuario)) {
            throw new AuthorizationException('Esta tarefa é de um processo restrito.');
        }

        $destino = $this->destino($tarefa);

        try {
            $acao();
        } catch (LogicException|AuthorizationException $erro) {
            return redirect()->to($destino)->withErrors(['acao' => $erro->getMessage()], 'acao');
        }

        return redirect()->to($destino)->with('status', $mensagem);
    }

    /**
     * Do quadro (arrastar e soltar), volta ao quadro com os mesmos filtros.
     * Só aceita endereço da própria lista de tarefas.
     */
    private function destino(Tarefa $tarefa): string
    {
        $voltar = (string) request()->input('voltar');

        return str_starts_with($voltar, '/tarefas?') || $voltar === '/tarefas' || $voltar === '/' || str_starts_with($voltar, '/?')
            ? url($voltar)
            : route('tarefas.show', $tarefa);
    }
}
