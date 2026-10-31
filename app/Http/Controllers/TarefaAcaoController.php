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
 * Ações da tarefa: iniciar, marcar feita, voltar a pendente, concluir,
 * reabrir, cancelar e comentar (núcleo D-44 a D-53; D44). Quem pode cada uma
 * é conferido no serviço App\Services\Tarefas.
 */
class TarefaAcaoController extends Controller
{
    public function __construct(private Tarefas $tarefas) {}

    public function iniciar(Request $request, Tarefa $tarefa): RedirectResponse
    {
        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->iniciar($tarefa, $request->user()), 'Tarefa em andamento.');
    }

    public function feita(Request $request, Tarefa $tarefa): RedirectResponse
    {
        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->marcarFeita($tarefa, $request->user()), 'Tarefa marcada como feita. Administradores e advogados principais foram avisados para conferir.');
    }

    public function pendente(Request $request, Tarefa $tarefa): RedirectResponse
    {
        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->voltarParaPendente($tarefa, $request->user()), 'Tarefa voltou a pendente.');
    }

    /**
     * Ao concluir, o sistema pergunta se deve criar a próxima tarefa (núcleo D-46).
     */
    public function concluir(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $concluiu = false;

        $resposta = $this->executar($request->user(), $tarefa, function () use ($tarefa, $request, &$concluiu): void {
            $this->tarefas->concluir($tarefa, $request->user());
            $concluiu = true;
        }, 'Tarefa concluída.');

        return $concluiu && ! $request->filled('voltar') ? $resposta->with('sugerir_proxima', true) : $resposta;
    }

    public function reabrir(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $motivo = $this->motivo($request, 'reabrir');

        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->reabrir($tarefa, $request->user(), $motivo), 'Tarefa reaberta.');
    }

    public function cancelar(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $motivo = $this->motivo($request, 'cancelar');

        return $this->executar($request->user(), $tarefa, fn () => $this->tarefas->cancelar($tarefa, $request->user(), $motivo), 'Tarefa cancelada.');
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
            throw new AuthorizationException('Esta tarefa é de um processo ou caso restrito.');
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

        return str_starts_with($voltar, '/tarefas?') || $voltar === '/tarefas'
            ? url($voltar)
            : route('tarefas.show', $tarefa);
    }
}
