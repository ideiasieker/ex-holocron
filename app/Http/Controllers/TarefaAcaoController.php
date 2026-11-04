<?php

namespace App\Http\Controllers;

use App\Models\Tarefa;
use App\Models\User;
use App\Services\Tarefas;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
