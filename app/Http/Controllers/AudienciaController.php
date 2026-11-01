<?php

namespace App\Http\Controllers;

use App\Enums\ModalidadeAudiencia;
use App\Enums\SituacaoAudiencia;
use App\Enums\TipoAudiencia;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Etiqueta;
use App\Models\Processo;
use App\Models\User;
use App\Services\Audiencias;
use App\Services\Remarcacoes;
use App\Services\Tarefas;
use App\Support\AvisosAgenda;
use App\Support\TarefasDaAudiencia;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

/**
 * Audiência: cadastro (com repetição), ficha, resultado e remarcação
 * (núcleo D-11, D-16, D-35, D-85a, D-86a).
 */
class AudienciaController extends Controller
{
    public function __construct(private Audiencias $audiencias, private Remarcacoes $remarcacoes) {}

    public function create(Request $request): View
    {
        Gate::authorize('prazos_audiencias.criar');

        $vinculo = null;
        $tipoVinculo = 'processo';

        foreach (['processo' => Processo::class, 'caso' => Caso::class] as $tipo => $classe) {
            if (filled($request->query($tipo))) {
                $registro = $classe::query()->where('codigo_publico', $request->query($tipo))->first();

                if ($registro !== null && $registro->visivelPara($request->user())) {
                    $vinculo = ['id' => $registro->id, 'nome' => TarefaController::nomeDoVinculo($registro)];
                    $tipoVinculo = $tipo;
                }
            }
        }

        return view('prazos-audiencias.audiencia-form', [
            'vinculo' => $vinculo,
            'tipoVinculo' => old('vinculo_tipo', $tipoVinculo),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'tipos' => TipoAudiencia::cases(),
            'modalidades' => ModalidadeAudiencia::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.criar');

        $tipoVinculo = $request->input('vinculo_tipo') === 'caso' ? 'caso' : 'processo';
        $request->merge(['vinculo_id' => $request->input('vinculo_'.$tipoVinculo)]);

        $dados = $request->validate([
            'vinculo_tipo' => ['required', 'in:processo,caso'],
            'vinculo_id' => ['required', 'integer', Rule::exists($tipoVinculo === 'caso' ? 'casos' : 'processos', 'id')->whereNull('deleted_at')],
            'tipo' => ['required', Rule::enum(TipoAudiencia::class)],
            'data_hora' => ['required', 'date', 'after:now'],
            'modalidade' => ['required', Rule::enum(ModalidadeAudiencia::class)],
            'local' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url:https', 'max:255'],
            'orgao' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'ocorrencias' => ['nullable', 'integer', 'min:1', 'max:'.Audiencias::MAXIMO_OCORRENCIAS],
            'intervalo_dias' => ['nullable', 'integer', 'min:1', 'max:365'],
        ], [
            'vinculo_id.required' => 'Escolha o processo ou o caso.',
            'data_hora.after' => 'A audiência precisa ser no futuro.',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
        ]);

        $registro = $tipoVinculo === 'caso' ? Caso::query()->findOrFail($dados['vinculo_id']) : Processo::query()->findOrFail($dados['vinculo_id']);
        Gate::authorize('ver-registro', $registro);

        $criadas = $this->audiencias->criar([
            $tipoVinculo.'_id' => $registro->id,
            'tipo' => $dados['tipo'],
            'data_hora' => Carbon::parse($dados['data_hora']),
            'modalidade' => $dados['modalidade'],
            'local' => $dados['local'] ?? null,
            'link' => $dados['link'] ?? null,
            'orgao' => $dados['orgao'] ?? null,
            'observacoes' => $dados['observacoes'] ?? null,
        ], array_values(array_unique(array_map('intval', $dados['responsaveis']))), $request->user(), (int) ($dados['ocorrencias'] ?? 1), (int) ($dados['intervalo_dias'] ?? 7));

        // A mesma etiqueta vale para todas as ocorrências da série.
        Etiqueta::sincronizar($criadas->first(), $request);
        $etiquetas = $criadas->first()->etiquetas()->get()->pluck('id')->all();
        $criadas->skip(1)->each(fn ($audiencia) => $audiencia->etiquetas()->sync($etiquetas));

        // Ao criar audiência, o sistema sugere a tarefa (núcleo D-16).
        return redirect()->route('audiencias.show', $criadas->first())
            ->with('status', $criadas->count() > 1 ? "{$criadas->count()} audiências cadastradas na série." : 'Audiência cadastrada.')
            ->with('sugerir_tarefa', true);
    }

    public function show(Request $request, Audiencia $audiencia): View
    {
        $this->exigirVisivel($request->user(), $audiencia);

        $audiencia->load(['processo', 'caso', 'responsaveis', 'audienciaAnterior', 'audienciaSeguinte', 'solicitacoes.solicitante', 'etiquetas']);

        return view('prazos-audiencias.audiencia', [
            'audiencia' => $audiencia,
            'serie' => $audiencia->serie ? Audiencia::query()->where('serie', $audiencia->serie)->orderBy('data_hora')->get() : collect(),
            'decide' => $request->user()->can('aprovar-remarcacao'),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'modalidades' => ModalidadeAudiencia::cases(),
            'sugerirTarefa' => (bool) $request->session()->get('sugerir_tarefa'),
            'sugestoes' => $audiencia->situacao === SituacaoAudiencia::Designada ? TarefasDaAudiencia::para($audiencia) : [],
            'poloCliente' => TarefasDaAudiencia::poloDoCliente($audiencia),
        ]);
    }

    /**
     * Responsáveis, órgão e observações. Data, local, link e modalidade só
     * mudam pela remarcação (núcleo D-85a).
     */
    public function update(Request $request, Audiencia $audiencia): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.editar');
        $this->exigirVisivel($request->user(), $audiencia);

        $dados = $request->validateWithBag('edicao', [
            'orgao' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ], ['responsaveis.required' => 'Escolha ao menos um responsável.']);

        $audiencia->update(['orgao' => $dados['orgao'] ?? null, 'observacoes' => $dados['observacoes'] ?? null]);
        $audiencia->responsaveis()->sync(array_map('intval', $dados['responsaveis']));
        AvisosAgenda::agenda($audiencia, false, $request->user());
        Etiqueta::sincronizar($audiencia, $request);

        return redirect()->route('audiencias.show', $audiencia)->with('status', 'Audiência atualizada.');
    }

    public function resultado(Request $request, Audiencia $audiencia): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.editar');
        $this->exigirVisivel($request->user(), $audiencia);

        $dados = $request->validateWithBag('resultado', [
            'situacao' => ['required', Rule::in([SituacaoAudiencia::Realizada->value, SituacaoAudiencia::Adiada->value, SituacaoAudiencia::Cancelada->value])],
            'resultado' => ['nullable', 'string', 'max:10000'],
        ]);

        try {
            $this->audiencias->registrarResultado($audiencia, SituacaoAudiencia::from($dados['situacao']), $dados['resultado'] ?? null);
        } catch (LogicException $erro) {
            return back()->withErrors(['resultado' => $erro->getMessage()], 'resultado')->withInput();
        }

        return redirect()->route('audiencias.show', $audiencia)->with('status', 'Resultado registrado.');
    }

    /**
     * Redesignar: quem decide remarca direto; os demais fazem o pedido (núcleo D-85a).
     */
    public function remarcar(Request $request, Audiencia $audiencia): RedirectResponse
    {
        $this->exigirVisivel($request->user(), $audiencia);

        $dados = $request->validateWithBag('remarcacao', [
            'data_hora' => ['required', 'date', 'after:now'],
            'modalidade' => ['required', Rule::enum(ModalidadeAudiencia::class)],
            'local' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url:https', 'max:255'],
            'motivo' => ['required', 'string', 'max:1000'],
        ], ['motivo.required' => 'Informe o motivo da remarcação.', 'data_hora.after' => 'A nova data precisa ser no futuro.']);

        if ($audiencia->situacao !== SituacaoAudiencia::Designada) {
            return back()->withErrors(['motivo' => 'Só audiência designada é remarcada.'], 'remarcacao');
        }

        $novos = [
            'data_hora' => Carbon::parse($dados['data_hora'])->format('Y-m-d H:i:s'),
            'modalidade' => $dados['modalidade'],
            'local' => $dados['local'] ?? null,
            'link' => $dados['link'] ?? null,
        ];

        if ($request->user()->can('aprovar-remarcacao')) {
            $this->remarcacoes->remarcarDireto($audiencia, $novos, $dados['motivo'], $request->user());

            return redirect()->route('audiencias.show', $audiencia->fresh()->audienciaSeguinte ?? $audiencia)->with('status', 'Audiência redesignada. A anterior ficou registrada.');
        }

        $this->remarcacoes->pedir($audiencia, $novos, $dados['motivo'], $request->user());

        return redirect()->route('audiencias.show', $audiencia)->with('status', 'Pedido de remarcação enviado ao administrador e ao advogado principal.');
    }

    /**
     * Cria as tarefas escolhidas entre as sugeridas para a audiência (núcleo D-16).
     */
    public function criarTarefas(Request $request, Audiencia $audiencia, Tarefas $tarefas): RedirectResponse
    {
        Gate::authorize('tarefas.criar');
        $this->exigirVisivel($request->user(), $audiencia);

        $sugestoes = collect(TarefasDaAudiencia::para($audiencia))->keyBy('chave');

        $dados = $request->validateWithBag('sugestoes', [
            'sugestoes' => ['required', 'array'],
            'sugestoes.*.criar' => ['nullable', 'boolean'],
            'sugestoes.*.descricao' => ['nullable', 'string', 'max:255'],
            'sugestoes.*.data' => ['nullable', 'date', 'after_or_equal:today'],
        ], ['sugestoes.*.data.after_or_equal' => 'A data da tarefa não pode ser anterior a hoje.']);

        $escolhidas = collect($dados['sugestoes'])->filter(fn (array $item, string $chave): bool => ! empty($item['criar']) && $sugestoes->has($chave));

        if ($escolhidas->isEmpty()) {
            return back()->withErrors(['sugestoes' => 'Marque ao menos uma tarefa.'], 'sugestoes');
        }

        $responsaveis = $audiencia->responsaveis()->pluck('users.id')->all();

        DB::transaction(function () use ($escolhidas, $sugestoes, $tarefas, $audiencia, $responsaveis, $request): void {
            foreach ($escolhidas as $chave => $item) {
                $sugestao = $sugestoes[$chave];

                $tarefas->criarTarefaDaAudiencia(
                    $audiencia,
                    filled($item['descricao'] ?? null) ? trim($item['descricao']) : $sugestao['descricao'],
                    filled($item['data'] ?? null) ? Carbon::parse($item['data']) : $sugestao['data'],
                    $sugestao['prioridade'],
                    $sugestao['detalhes'] ?: null,
                    $responsaveis,
                    $request->user(),
                );
            }
        });

        return redirect()->route('audiencias.show', $audiencia)->with('status', $escolhidas->count() === 1 ? 'Tarefa criada.' : "{$escolhidas->count()} tarefas criadas.");
    }

    public function destroy(Request $request, Audiencia $audiencia): RedirectResponse
    {
        Gate::authorize('prazos_audiencias.excluir');
        $this->exigirVisivel($request->user(), $audiencia);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $audiencia->excluir($motivo);

        return redirect()->route('prazos-audiencias.index', ['aba' => 'audiencias'])->with('status', 'Audiência excluída.');
    }

    private function exigirVisivel(User $usuario, Audiencia $audiencia): void
    {
        if (! $audiencia->visivelPara($usuario)) {
            throw new AuthorizationException('Esta audiência é de um processo ou caso restrito.');
        }
    }
}
