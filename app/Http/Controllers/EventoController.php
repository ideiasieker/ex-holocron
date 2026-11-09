<?php

namespace App\Http\Controllers;

use App\Enums\EventoCaso;
use App\Enums\ModalidadeAtendimento;
use App\Enums\SituacaoEvento;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Evento;
use App\Models\Processo;
use App\Models\User;
use App\Services\Atendimentos;
use App\Services\LinhaDoTempo;
use App\Support\AvisosAgenda;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Evento da Agenda: reunião ou compromisso, com ou sem vínculo (núcleo D-33,
 * D-77; D-23d: botão do Meet para qualquer usuário).
 */
class EventoController extends Controller
{
    private const VINCULOS = ['processo' => Processo::class, 'atendimento' => Atendimento::class];

    public function create(Request $request): View
    {
        Gate::authorize('agenda.criar');

        $data = filled($request->query('data')) ? Carbon::parse($request->query('data')) : now()->addHour()->startOfHour();
        $evento = new Evento(['inicio' => $data->copy()->setTime($data->hour ?: 9, 0), 'fim' => $data->copy()->setTime(($data->hour ?: 9) + 1, 0)]);

        // Atalho: agendar a partir do atendimento (D-77) ou do processo.
        foreach (self::VINCULOS as $tipo => $classe) {
            if (filled($request->query($tipo))) {
                $registro = $classe::query()->where('codigo_publico', $request->query($tipo))->first();

                if ($registro !== null && (! method_exists($registro, 'visivelPara') || $registro->visivelPara($request->user()))) {
                    $evento->{$tipo.'_id'} = $registro->id;
                }
            }
        }

        return view('agenda.evento-form', $this->dadosDoFormulario($evento, [$request->user()->id]));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('agenda.criar');

        [$dados, $responsaveis] = $this->validar($request);

        $evento = DB::transaction(function () use ($dados, $responsaveis, $request): Evento {
            $evento = Evento::create([...$dados, 'criado_por' => $request->user()->id]);
            $evento->responsaveis()->sync($responsaveis);

            // Atendimento nasce com o evento (D-23a revista): fica vazio até o dia, quando o responsável preenche.
            if ($request->input('vinculo_tipo') === 'novo_atendimento') {
                $atendimento = app(Atendimentos::class)->criar([
                    'descricao' => $evento->titulo,
                    'modalidade' => filled($evento->link_meet) ? ModalidadeAtendimento::Virtual : ModalidadeAtendimento::Presencial,
                ], [(int) $evento->contato_id], (int) $evento->contato_id, $responsaveis);
                $evento->update(['atendimento_id' => $atendimento->id]);
            }

            AvisosAgenda::agenda($evento, true, $request->user());
            Etiqueta::sincronizar($evento, $request);

            if ($evento->processo_id !== null) {
                app(LinhaDoTempo::class)->registrar($evento->processo, EventoCaso::EventoAgenda, 'Evento agendado: '.$evento->titulo, $request->user(), ['evento_id' => $evento->id]);
            }

            return $evento;
        });

        return redirect()->route('eventos.show', $evento)->with('status', 'Evento agendado.');
    }

    public function show(Request $request, Evento $evento): View
    {
        $this->exigirVisivel($request->user(), $evento);

        $evento->load(['responsaveis', 'processo', 'atendimento.contatos', 'criador']);

        return view('agenda.evento', ['evento' => $evento]);
    }

    public function edit(Request $request, Evento $evento): View
    {
        Gate::authorize('agenda.editar');
        $this->exigirVisivel($request->user(), $evento);

        return view('agenda.evento-form', $this->dadosDoFormulario($evento, $evento->responsaveis()->pluck('users.id')->all()));
    }

    public function update(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('agenda.editar');
        $this->exigirVisivel($request->user(), $evento);

        [$dados, $responsaveis] = $this->validar($request);

        DB::transaction(function () use ($evento, $dados, $responsaveis, $request): void {
            $evento->update($dados);
            $evento->responsaveis()->sync($responsaveis);
            AvisosAgenda::agenda($evento, false, $request->user());
            Etiqueta::sincronizar($evento, $request);
        });

        return redirect()->route('eventos.show', $evento)->with('status', 'Evento atualizado.');
    }

    public function situacao(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('agenda.editar');
        $this->exigirVisivel($request->user(), $evento);

        $dados = $request->validate([
            'situacao' => ['required', Rule::enum(SituacaoEvento::class)],
            'motivo_cancelamento' => ['required_if:situacao,'.SituacaoEvento::Cancelado->value, 'nullable', 'string', 'max:500'],
        ], ['motivo_cancelamento.required_if' => 'Informe o motivo do cancelamento.']);

        $evento->update([
            'situacao' => $dados['situacao'],
            'motivo_cancelamento' => $dados['situacao'] === SituacaoEvento::Cancelado->value ? trim((string) $dados['motivo_cancelamento']) : null,
        ]);

        return redirect()->route('eventos.show', $evento)->with('status', 'Evento: '.$evento->situacao->rotulo().'.');
    }

    public function destroy(Request $request, Evento $evento): RedirectResponse
    {
        Gate::authorize('agenda.excluir');
        $this->exigirVisivel($request->user(), $evento);

        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo da exclusão.'],
        )['motivo'];

        $evento->excluir($motivo);

        return redirect()->route('agenda.index')->with('status', 'Evento excluído.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validar(Request $request): array
    {
        $tipo = in_array($request->input('vinculo_tipo'), [...array_keys(self::VINCULOS), 'novo_atendimento'], true) ? $request->input('vinculo_tipo') : 'nenhum';
        // "Novo atendimento" não aponta para registro existente: o atendimento é criado junto com o evento.
        $semRegistro = in_array($tipo, ['nenhum', 'novo_atendimento'], true);
        $request->merge(['vinculo_tipo' => $tipo, 'vinculo_id' => $semRegistro ? null : $request->input('vinculo_'.$tipo)]);
        $diaInteiro = $request->boolean('dia_inteiro');

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:10000'],
            'dia_inteiro' => ['boolean'],
            'inicio' => ['required', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
            'local' => ['nullable', 'string', 'max:255'],
            'link_meet' => ['nullable', 'url:https', 'max:255'],
            'contato_id' => ['required_if:vinculo_tipo,novo_atendimento', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'vinculo_tipo' => ['required', 'in:nenhum,processo,atendimento,novo_atendimento'],
            'vinculo_id' => [
                'nullable',
                'required_unless:vinculo_tipo,nenhum,novo_atendimento',
                'integer',
                $semRegistro ? null : Rule::exists((new (self::VINCULOS[$tipo]))->getTable(), 'id')->whereNull('deleted_at'),
            ],
            'responsaveis' => ['required', 'array', 'min:1'],
            'responsaveis.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ], [
            'vinculo_id.required_unless' => 'Escolha o registro do vínculo, ou marque "Sem vínculo".',
            'fim.after_or_equal' => 'O fim não pode ser antes do início.',
            'responsaveis.required' => 'Escolha ao menos um responsável.',
            'link_meet.url' => 'O link precisa começar com https://.',
        ], ['titulo' => 'título', 'descricao' => 'descrição', 'inicio' => 'início']);

        if (! $semRegistro) {
            $registro = (self::VINCULOS[$tipo])::query()->findOrFail($dados['vinculo_id']);

            if (method_exists($registro, 'visivelPara') && ! $registro->visivelPara($request->user())) {
                throw new AuthorizationException('Você não tem acesso a esse registro.');
            }
        }

        $inicio = Carbon::parse($dados['inicio']);

        return [[
            'titulo' => trim($dados['titulo']),
            'descricao' => $dados['descricao'] ?? null,
            'dia_inteiro' => $diaInteiro,
            'inicio' => $diaInteiro ? $inicio->copy()->startOfDay() : $inicio,
            'fim' => filled($dados['fim'] ?? null) ? Carbon::parse($dados['fim']) : null,
            'local' => $dados['local'] ?? null,
            'link_meet' => $dados['link_meet'] ?? null,
            'contato_id' => filled($dados['contato_id'] ?? null) ? (int) $dados['contato_id'] : null,
            'processo_id' => $tipo === 'processo' ? (int) $dados['vinculo_id'] : null,
            'atendimento_id' => $tipo === 'atendimento' ? (int) $dados['vinculo_id'] : null,
        ], array_values(array_unique(array_map('intval', $dados['responsaveis'])))];
    }

    private function exigirVisivel(User $usuario, Evento $evento): void
    {
        if (! $evento->visivelPara($usuario)) {
            throw new AuthorizationException('Este evento é de um processo restrito.');
        }
    }

    /**
     * @param  list<int>  $responsaveis
     * @return array<string, mixed>
     */
    private function dadosDoFormulario(Evento $evento, array $responsaveis): array
    {
        $tipo = match (true) {
            $evento->processo_id !== null => 'processo',
            $evento->atendimento_id !== null => 'atendimento',
            default => 'nenhum',
        };
        $registro = $tipo === 'nenhum' ? null : (self::VINCULOS[$tipo])::query()->find($evento->{$tipo.'_id'});

        return [
            'evento' => $evento,
            'vinculoTipo' => old('vinculo_tipo', $tipo),
            'vinculo' => $registro ? ['id' => $registro->id, 'nome' => TarefaController::nomeDoVinculo($registro)] : null,
            'responsaveis' => array_map('intval', (array) old('responsaveis', $responsaveis)),
            'contatos' => Contato::query()->orderBy('nome')->limit(500)->get(['id', 'nome']),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
