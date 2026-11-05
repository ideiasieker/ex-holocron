<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\AbrangenciaFeriado;
use App\Enums\AcaoPermissao;
use App\Enums\GatilhoWorkflow;
use App\Enums\GrupoWorkflow;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Enums\TipoAcaoWorkflow;
use App\Enums\TipoDiaSemExpediente;
use App\Http\Controllers\Controller;
use App\Models\Equipe;
use App\Models\EscritorioDados;
use App\Models\Feriado;
use App\Models\PermissaoPerfil;
use App\Models\PreferenciaVisual;
use App\Models\User;
use App\Models\WorkflowRegra;
use App\Services\FluxosDeTarefas;
use App\Services\Permissoes;
use App\Support\CoresAgenda;
use App\Support\ItensPersonalizaveis;
use App\Support\PainelInicial;
use App\Support\TemaVisual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;

/**
 * Configurações (bloco E): permissões (matriz D35), feriados, equipes,
 * fluxos de tarefas, WhatsApp Business e Aparência.
 */
class SistemaController extends Controller
{
    // ---------------------------------------------------------------- Permissões (E2)

    public function permissoes(Permissoes $permissoes): View
    {
        $matriz = [];

        foreach (Perfil::cases() as $perfil) {
            $usuario = new User(['perfil' => $perfil, 'ativo' => true]);

            foreach (Modulo::cases() as $modulo) {
                foreach (AcaoPermissao::cases() as $acao) {
                    $matriz[$perfil->value][$modulo->value][$acao->value] = $permissoes->pode($usuario, $modulo, $acao);
                }
            }
        }

        return view('configuracoes.permissoes', ['matriz' => $matriz]);
    }

    public function salvarPermissoes(Request $request): RedirectResponse
    {
        $marcadas = $request->input('permitido', []);

        foreach (Perfil::cases() as $perfil) {
            foreach (Modulo::cases() as $modulo) {
                foreach (AcaoPermissao::cases() as $acao) {
                    $permitido = (bool) ($marcadas[$perfil->value][$modulo->value][$acao->value] ?? false);

                    // O administrador nunca perde Configurações, para não se trancar fora.
                    if ($perfil === Perfil::Administrador && $modulo === Modulo::Configuracoes) {
                        $permitido = true;
                    }

                    $linha = PermissaoPerfil::query()->firstOrNew(['perfil' => $perfil->value, 'modulo' => $modulo->value, 'acao' => $acao->value]);

                    if (! $linha->exists || $linha->permitido !== $permitido) {
                        $linha->permitido = $permitido;
                        $linha->save();
                    }
                }
            }
        }

        return back()->with('status', 'Permissões salvas.');
    }

    // ---------------------------------------------------------------- Feriados (E3)

    public function feriados(Request $request): View
    {
        $ano = (int) $request->query('ano', (string) today()->year);

        return view('configuracoes.feriados', [
            'ano' => $ano,
            'feriados' => Feriado::query()->whereYear('data', $ano)->orderBy('data')->get(),
        ]);
    }

    public function salvarFeriado(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date'],
            'descricao' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::enum(TipoDiaSemExpediente::class)],
            'abrangencia' => ['required', Rule::enum(AbrangenciaFeriado::class)],
            'uf' => ['nullable', 'string', 'size:2', 'required_if:abrangencia,estadual,municipal'],
            'municipio' => ['nullable', 'string', 'max:120', 'required_if:abrangencia,municipal'],
            'tribunal' => ['nullable', 'string', 'max:60', 'required_if:abrangencia,tribunal'],
            'ato_normativo' => ['nullable', 'string', 'max:255'],
        ]);

        Feriado::create([...$dados, 'uf' => isset($dados['uf']) ? mb_strtoupper($dados['uf']) : null]);

        return back()->with('status', 'Dia sem expediente cadastrado. Os prazos passam a considerá-lo.');
    }

    public function excluirFeriado(Request $request, Feriado $feriado): RedirectResponse
    {
        $feriado->excluir((string) $request->input('motivo', 'Cadastro removido pelo administrador.'));

        return back()->with('status', 'Dia removido.');
    }

    // ---------------------------------------------------------------- Equipes (E3)

    public function equipes(): View
    {
        return view('configuracoes.equipes', [
            'equipes' => Equipe::query()->with('usuarios:id,name')->orderBy('nome')->get(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function salvarEquipe(Request $request, ?Equipe $equipe = null): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'ativo' => ['boolean'],
            'usuarios' => ['array'],
            'usuarios.*' => ['integer', 'exists:users,id'],
        ]);

        $equipe ??= new Equipe;
        $equipe->fill(['nome' => $dados['nome'], 'ativo' => $request->boolean('ativo', true)])->save();
        $equipe->usuarios()->sync($dados['usuarios'] ?? []);

        return back()->with('status', "Equipe \"{$equipe->nome}\" salva.");
    }

    // ---------------------------------------------------------------- Fluxos de tarefas (E4)

    public function fluxos(Request $request): View
    {
        $grupo = GrupoWorkflow::tryFrom((string) $request->query('grupo'));

        return view('configuracoes.fluxos', [
            'grupo' => $grupo,
            'regras' => WorkflowRegra::query()->with('acoes')->when($grupo, fn ($consulta) => $consulta->where('grupo', $grupo))->orderByDesc('ativo')->orderBy('nome')->get(),
        ]);
    }

    public function salvarFluxo(Request $request, FluxosDeTarefas $fluxos): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'grupo' => ['required', Rule::enum(GrupoWorkflow::class)],
            'gatilho' => ['required', Rule::enum(GatilhoWorkflow::class)],
            'tipo' => ['required', Rule::in([TipoAcaoWorkflow::CriarTarefa->value, TipoAcaoWorkflow::Notificar->value])],
            'descricao' => ['nullable', 'string', 'max:255', 'required_if:tipo,criar_tarefa'],
            'dias' => ['nullable', 'integer', 'min:0', 'max:365'],
            'mensagem' => ['nullable', 'string', 'max:500', 'required_if:tipo,notificar'],
        ]);

        $parametros = $dados['tipo'] === TipoAcaoWorkflow::CriarTarefa->value
            ? ['descricao' => $dados['descricao'], 'dias' => (int) ($dados['dias'] ?? 0)]
            : ['titulo' => $dados['nome'], 'mensagem' => $dados['mensagem']];

        try {
            $fluxos->criar(['nome' => $dados['nome'], 'grupo' => $dados['grupo'], 'gatilho' => $dados['gatilho']], [['tipo' => $dados['tipo'], 'parametros' => $parametros]], $request->user());
        } catch (LogicException $erro) {
            throw ValidationException::withMessages(['nome' => $erro->getMessage()]);
        }

        return back()->with('status', 'Fluxo criado e ligado. O worker da fila executa as ações quando o gatilho acontecer.');
    }

    public function alternarFluxo(Request $request, WorkflowRegra $regra, FluxosDeTarefas $fluxos): RedirectResponse
    {
        $regra->ativo ? $fluxos->desligar($regra, $request->user()) : $fluxos->religar($regra, $request->user());

        return back()->with('status', $regra->fresh()->ativo ? 'Fluxo religado.' : 'Fluxo desligado.');
    }

    // ---------------------------------------------------------------- WhatsApp e Aparência (E5)

    public function whatsapp(): View
    {
        return view('configuracoes.whatsapp');
    }

    public function aparencia(Request $request): View
    {
        $usuario = $request->user();
        $personalizadas = TemaVisual::doUsuario($usuario);
        $temaDosItens = (string) $request->query('tema', 'dashboard');
        $temaDosItens = array_key_exists($temaDosItens, TemaVisual::TEMAS) ? $temaDosItens : 'dashboard';

        return view('configuracoes.aparencia', [
            'cores' => TemaVisual::CORES,
            'valores' => collect(TemaVisual::CORES)->mapWithKeys(fn (array $cor, string $chave): array => [$chave => $personalizadas[$chave] ?? $cor['padrao']])->all(),
            'personalizado' => TemaVisual::pessoais($usuario) !== [],
            'temaPadrao' => TemaVisual::temaPadraoDoEscritorio(),
            'temas' => array_intersect_key(TemaVisual::TEMAS, array_flip(TemaVisual::temasOferecidos())),
            'todosTemas' => TemaVisual::TEMAS,
            'temasOferecidos' => TemaVisual::temasOferecidos(),
            'temaAtivo' => TemaVisual::temaDoUsuario($usuario),
            'painel' => PainelInicial::ordem($usuario),
            'coresAgenda' => CoresAgenda::atuais(),
            'podeGerirAgenda' => CoresAgenda::podeGerir($usuario),
            'tiposAgenda' => CoresAgenda::TIPOS,
            'estadosAgenda' => CoresAgenda::ESTADOS,
            'itensPersonalizaveis' => ItensPersonalizaveis::ITENS,
            'itensSalvos' => ItensPersonalizaveis::doTema($temaDosItens),
            'temaDosItens' => $temaDosItens,
            'podeGerirItens' => $usuario->eAdministrador(),
        ]);
    }

    /**
     * Salva as cores do usuário. Cor igual ao padrão não precisa ser guardada.
     */
    public function salvarAparencia(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'cores' => ['required', 'array'],
            'cores.*' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['cores.*.regex' => 'Escolha uma cor válida.']);

        $cores = collect($dados['cores'])
            ->filter(fn ($valor, $chave): bool => array_key_exists($chave, TemaVisual::CORES) && filled($valor))
            ->map(fn (string $valor): string => strtoupper($valor))
            ->filter(fn (string $valor, string $chave): bool => $valor !== strtoupper(TemaVisual::CORES[$chave]['padrao']))
            ->all();

        PreferenciaVisual::query()->updateOrCreate(['user_id' => $request->user()->id], ['cores' => $cores ?: null]);

        return redirect()->route('configuracoes.aparencia')->with('status', 'Aparência salva para o seu usuário.');
    }

    /**
     * Volta ao tema atual, apagando as cores personalizadas do usuário.
     */
    public function restaurarAparencia(Request $request): RedirectResponse
    {
        PreferenciaVisual::query()->where('user_id', $request->user()->id)->update(['cores' => null]);

        return redirect()->route('configuracoes.aparencia')->with('status', 'Tema atual restaurado.');
    }

    /**
     * Aplica o tema de teste ao usuário (pode voltar ao atual quando quiser).
     */
    /**
     * Ordem e visibilidade dos blocos da tela inicial, do usuário.
     */
    public function salvarPainel(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'blocos' => ['required', 'array'],
            'blocos.*.chave' => ['required', Rule::in(array_keys(PainelInicial::BLOCOS))],
            'blocos.*.visivel' => ['nullable', 'boolean'],
        ]);

        $blocos = collect($dados['blocos'])->unique('chave')->map(fn (array $bloco): array => [
            'chave' => $bloco['chave'],
            'visivel' => (bool) ($bloco['visivel'] ?? false),
        ])->values()->all();

        // Mantém as outras chaves do painel (ex.: cores da agenda).
        $preferencia = PreferenciaVisual::query()->firstOrNew(['user_id' => $request->user()->id]);
        $preferencia->painel = [...($preferencia->painel ?? []), 'blocos' => $blocos];
        $preferencia->save();

        return redirect()->route('configuracoes.aparencia')->with('status', 'Tela inicial salva.');
    }

    /**
     * Cores da agenda do usuário: tipo (evento, audiência, prazo, tarefa) por estado (atrasado, dia da execução, futuro).
     */
    /**
     * Cores de cada item de tela, salvas no tema Dashboard para todos. Só o administrador.
     */
    public function salvarItensPersonalizados(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador define as cores dos itens.');

        $dados = $request->validate([
            'tema' => ['required', Rule::in(array_keys(TemaVisual::TEMAS))],
            'itens' => ['nullable', 'array'],
            'itens.*' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['itens.*.regex' => 'Escolha uma cor válida.']);

        // Hover e ativo só valem quando a caixa "usar" está marcada; sem ela, a parte volta ao padrão do tema.
        $usar = (array) $request->input('usar', []);
        $valores = collect($dados['itens'] ?? [])
            ->filter(fn ($valor, string $chave): bool => ! str_contains($chave, '#') || array_key_exists($chave, $usar))
            ->all();

        ItensPersonalizaveis::salvar($dados['tema'], $valores);

        return redirect()->route('configuracoes.aparencia', ['tema' => $dados['tema']])->with('status', 'Cores dos itens salvas no tema '.TemaVisual::TEMAS[$dados['tema']]['rotulo'].'.');
    }

    /**
     * Volta um item ao padrão do sistema. Só o administrador.
     */
    public function restaurarItemPersonalizado(Request $request, string $chave): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador define as cores dos itens.');
        abort_unless(array_key_exists($chave, ItensPersonalizaveis::ITENS), 404);
        $temaDosItens = (string) $request->input('tema', 'dashboard');
        ItensPersonalizaveis::restaurar($temaDosItens, $chave);

        return redirect()->route('configuracoes.aparencia', ['tema' => $temaDosItens])->with('status', 'Item restaurado para o padrão do sistema.');
    }

    /**
     * Escolhe quais temas o escritório oferece aos usuários. Só o administrador.
     */
    public function salvarTemasOferecidos(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador escolhe os temas oferecidos.');

        $dados = $request->validate(['temas' => ['nullable', 'array'], 'temas.*' => ['string']]);

        TemaVisual::salvarTemasOferecidos($dados['temas'] ?? []);

        return redirect()->route('configuracoes.aparencia')->with('status', 'Temas oferecidos salvos.');
    }

    public function salvarCoresAgenda(Request $request): RedirectResponse
    {
        abort_unless(CoresAgenda::podeGerir($request->user()), 403);

        $dados = $request->validate([
            'agenda' => ['required', 'array'],
            'agenda.*' => ['required', 'array'],
            'agenda.*.*' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['agenda.*.*.regex' => 'Escolha uma cor válida.']);

        $cores = collect($dados['agenda'])
            ->only(array_keys(CoresAgenda::TIPOS))
            ->map(fn (array $estados): array => collect($estados)
                ->only(array_keys(CoresAgenda::ESTADOS))
                ->map(fn (string $cor): string => strtoupper($cor))
                ->all())
            ->all();

        $escritorio = EscritorioDados::atual();
        $escritorio->cores_agenda = $cores;
        $escritorio->save();
        CoresAgenda::esquecer();

        return redirect()->route('configuracoes.aparencia')->with('status', 'Cores da agenda salvas para todo o escritório.');
    }

    /**
     * Volta as cores da agenda do escritório aos padrões.
     */
    public function restaurarCoresAgenda(Request $request): RedirectResponse
    {
        abort_unless(CoresAgenda::podeGerir($request->user()), 403);

        $escritorio = EscritorioDados::atual();
        $escritorio->cores_agenda = null;
        $escritorio->save();
        CoresAgenda::esquecer();

        return redirect()->route('configuracoes.aparencia')->with('status', 'Cores da agenda voltaram ao padrão.');
    }

    /**
     * Aplica um dos temas prontos ao usuário. O tema "atual" limpa as cores personalizadas.
     */
    /**
     * Define o tema padrão do escritório (só administrador). "atual" tira o padrão e volta ao tema do sistema.
     */
    public function definirTemaPadrao(Request $request, string $tema): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador define o tema padrão do escritório.');
        abort_unless(array_key_exists($tema, TemaVisual::TEMAS), 404);

        $escritorio = EscritorioDados::atual();
        $escritorio->tema_padrao = $tema === 'atual' ? null : $tema;
        $escritorio->save();

        $rotulo = TemaVisual::TEMAS[$tema]['rotulo'];

        return redirect()->route('configuracoes.aparencia')->with('status', $tema === 'atual'
            ? 'Tema padrão do escritório removido: todos voltam ao tema do sistema, salvo cores pessoais.'
            : "Tema \"{$rotulo}\" definido como padrão do escritório para quem não tem cores próprias.");
    }

    public function aplicarTema(Request $request, string $tema): RedirectResponse
    {
        abort_unless(array_key_exists($tema, TemaVisual::TEMAS), 404);

        PreferenciaVisual::query()->updateOrCreate(['user_id' => $request->user()->id], ['cores' => TemaVisual::coresDoTema($tema)]);

        return redirect()->route('configuracoes.aparencia')->with('status', 'Tema "'.TemaVisual::TEMAS[$tema]['rotulo'].'" aplicado para o seu usuário.');
    }
}
