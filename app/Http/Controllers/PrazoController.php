<?php

namespace App\Http\Controllers;

use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Models\EstadoPrazo;
use App\Models\Etiqueta;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\User;
use App\Services\Prazos;
use App\Services\Remarcacoes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

/**
 * Prazo processual: cadastro manual, ficha com histórico de versões, estado e
 * remarcação (D08, D42, D43; núcleo D-84, D-85a).
 */
class PrazoController extends Controller
{
    public function __construct(private Prazos $prazos, private Remarcacoes $remarcacoes) {}

    public function create(Request $request): View
    {
        Gate::authorize('prazos_audiencias.criar');

        $processo = filled($request->query('processo'))
            ? Processo::query()->where('codigo_publico', $request->query('processo'))->first()
            : null;

        return view('prazos-audiencias.prazo-form', [
            'processo' => $processo && $processo->visivelPara($request->user()) ? $processo : null,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'tipos' => TipoPrazo::cases(),
            'contagens' => TipoContagem::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.criar');

        $dados = $request->validate([
            'processo_id' => ['required', 'integer', Rule::exists('processos', 'id')->whereNull('deleted_at')],
            ...$this->regrasDaContagem(),
            'descricao' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::enum(TipoPrazo::class)],
        ], ['processo_id.required' => 'Escolha o processo.'], $this->nomesDosCampos());

        $processo = Processo::query()->findOrFail($dados['processo_id']);
        Gate::authorize('ver-registro', $processo);

        $prazo = $this->prazos->criar([
            'processo_id' => $processo->id,
            'descricao' => trim($dados['descricao']),
            'tipo' => $dados['tipo'],
            ...$this->contagem($dados, $processo->tribunal),
        ], $request->user());

        $prazo->responsaveis()->sync(array_map('intval', $dados['responsaveis']));

        Etiqueta::sincronizar($prazo, $request);

        return redirect()->route('prazos.show', $prazo)->with('status', 'Prazo cadastrado.');
    }

    public function show(Request $request, Prazo $prazo): View
    {
        $this->exigirVisivel($request->user(), $prazo);

        $prazo->load(['processo', 'responsavel', 'estado', 'historico.autor', 'publicacao', 'andamento', 'solicitacoes.solicitante']);

        return view('prazos-audiencias.prazo', [
            'prazo' => $prazo,
            'decide' => $request->user()->can('aprovar-remarcacao'),
            'estados' => EstadoPrazo::query()->where('ativo', true)->orderBy('id')->get(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'contagens' => TipoContagem::cases(),
        ]);
    }

    public function estado(Request $request, Prazo $prazo): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.editar');
        $this->exigirVisivel($request->user(), $prazo);

        $dados = $request->validate(['estado_id' => ['required', 'integer', Rule::exists('estados_prazo', 'id')->where('ativo', true)]]);

        $this->prazos->mudarEstado($prazo, EstadoPrazo::query()->findOrFail($dados['estado_id']), $request->user());

        return redirect()->route('prazos.show', $prazo)->with('status', 'Estado do prazo: '.$prazo->fresh()->estado->nome.'.');
    }

    /**
     * Quem decide remarca direto; os demais fazem o pedido (núcleo D-85a).
     */
    public function remarcar(Request $request, Prazo $prazo): RedirectResponse
    {
        $this->exigirVisivel($request->user(), $prazo);

        $dados = $request->validateWithBag('remarcacao', [
            ...$this->regrasDaContagem(),
            'motivo' => ['required', 'string', 'max:1000'],
        ], ['motivo.required' => 'Informe o motivo da remarcação.'], $this->nomesDosCampos());

        $novos = $this->contagem($dados, $prazo->processo?->tribunal);
        $novos['data_inicio'] = Carbon::parse($novos['data_inicio'])->toDateString();
        $novos['data_fim'] = Carbon::parse($novos['data_fim'])->toDateString();

        try {
            if ($request->user()->can('aprovar-remarcacao')) {
                $this->remarcacoes->remarcarDireto($prazo, $novos, $dados['motivo'], $request->user());
                $prazo->responsaveis()->sync(array_map('intval', $dados['responsaveis']));
                $mensagem = 'Prazo remarcado. A versão anterior ficou no histórico.';
            } else {
                $this->remarcacoes->pedir($prazo, $novos, $dados['motivo'], $request->user());
                $mensagem = 'Pedido de remarcação enviado ao administrador e ao advogado principal.';
            }
        } catch (LogicException $erro) {
            return back()->withErrors(['motivo' => $erro->getMessage()], 'remarcacao')->withInput();
        }

        return redirect()->route('prazos.show', $prazo)->with('status', $mensagem);
    }

    public function destroy(Request $request, Prazo $prazo): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.excluir');
        $this->exigirVisivel($request->user(), $prazo);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $prazo->excluir($motivo);

        return redirect()->route('prazos-audiencias.index')->with('status', 'Prazo excluído.');
    }

    /**
     * @return array<string, mixed>
     */
    private function regrasDaContagem(): array
    {
        return [
            'data_inicio' => ['required', 'date'],
            'dias' => ['required', 'integer', 'min:0', 'max:3650'],
            'tipo_contagem' => ['required', Rule::enum(TipoContagem::class)],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function nomesDosCampos(): array
    {
        return [
            'descricao' => 'descrição',
            'data_inicio' => 'início',
            'tipo_contagem' => 'contagem',
            'data_fim' => 'fim',
            'responsaveis' => 'responsáveis',
        ];
    }

    /**
     * Sem a data final, o sistema calcula (D-10: o advogado confere).
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function contagem(array $dados, ?string $tribunal): array
    {
        $inicio = Carbon::parse($dados['data_inicio']);

        return [
            'data_inicio' => $inicio->toDateString(),
            'dias' => (int) $dados['dias'],
            'tipo_contagem' => $dados['tipo_contagem'],
            'data_fim' => filled($dados['data_fim'] ?? null)
                ? Carbon::parse($dados['data_fim'])->toDateString()
                : Prazos::calcularFim($inicio, (int) $dados['dias'], TipoContagem::from($dados['tipo_contagem']), $tribunal)->toDateString(),
            'responsavel_id' => (int) $dados['responsaveis'][0],
        ];
    }

    private function exigirVisivel(User $usuario, Prazo $prazo): void
    {
        if (! $prazo->visivelPara($usuario)) {
            throw new AuthorizationException('Este prazo é de um processo restrito.');
        }
    }
}
