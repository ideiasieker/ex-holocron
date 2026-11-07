<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\ModalidadeAudiencia;
use App\Enums\MostrarEtiquetaEm;
use App\Enums\SituacaoPublicacao;
use App\Enums\TipoAudiencia;
use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Models\Etiqueta;
use App\Models\OabMonitorada;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\Publicacoes;
use App\Services\SugestorPrazo;
use App\Support\CpfCnpj;
use App\Support\Exportacao;
use App\Support\NumeroCnj;
use App\Support\OrdenarLista;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Publicações: indicadores, filtros, exportação, vínculo, tratamento e
 * descarte (núcleo D-102 a D-111; D42). Publicação de processo que o usuário
 * não pode ver não aparece para ele (D-66).
 */
class PublicacaoController extends Controller
{
    public function __construct(private Publicacoes $publicacoes) {}

    public function index(Request $request, Auditoria $auditoria): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date'],
            'responsavel' => ['nullable', 'array'],
            'responsavel.*' => ['integer'],
            'tipo' => ['nullable', 'string', 'max:100'],
            'vinculo' => ['nullable', 'in:vinculada,pendente'],
            'situacao' => ['nullable', 'in:nao_tratada,tratada,descartada,todas'],
            'tribunal' => ['nullable', 'string', 'max:30'],
            'oab' => ['nullable', 'array'],
            'oab.*' => ['string', 'max:20'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            'etiqueta' => ['nullable', 'integer'],
        ]);

        $usuario = $request->user();
        $consulta = $this->filtrar($this->visiveis($usuario), $filtros)
            ->with(['processo', 'etiquetas', 'oabs.usuario', 'oabs.destinatarios'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $busca, $etiqueta) => $busca->comEtiqueta((int) $etiqueta));

        $consulta = OrdenarLista::aplicar($consulta, $request, [
            'divulgacao' => 'publicacoes.data_disponibilizacao',
            'tribunal' => 'publicacoes.tribunal',
            'tipo' => 'publicacoes.tipo_ato',
            'situacao' => 'publicacoes.situacao',
        ], 'divulgacao', 'desc');

        // Exportação com os filtros aplicados (D-109). Fica na auditoria.
        if (Exportacao::formato($request) !== null) {
            $auditoria->registrar(acao: AcaoAuditoria::Exportar, entidade: 'publicacoes', dadosDepois: ['filtros' => $filtros]);

            return $this->exportar(Exportacao::formato($request), $consulta);
        }

        // Indicadores do dia (D-111), sem os filtros.
        $hoje = today();
        $indicadores = [
            'Não tratadas de hoje' => $this->visiveis($usuario)->where('situacao', SituacaoPublicacao::NaoTratada)->whereDate('coletado_em', $hoje)->count(),
            'Tratadas hoje' => $this->visiveis($usuario)->where('situacao', SituacaoPublicacao::Tratada)->whereDate('tratada_em', $hoje)->count(),
            'Descartadas hoje' => $this->visiveis($usuario)->where('situacao', SituacaoPublicacao::Descartada)->whereDate('tratada_em', $hoje)->count(),
            'Total não tratadas' => $this->visiveis($usuario)->where('situacao', SituacaoPublicacao::NaoTratada)->count(),
        ];

        return view('publicacoes.index', [
            'publicacoes' => $consulta->paginate(25)->withQueryString(),
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Publicacao),
            'filtros' => $filtros,
            'indicadores' => $indicadores,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'tipos' => Publicacao::query()->whereNotNull('tipo_ato')->distinct()->orderBy('tipo_ato')->limit(100)->pluck('tipo_ato'),
            'tribunais' => Publicacao::query()->distinct()->orderBy('tribunal')->limit(100)->pluck('tribunal'),
            'oabs' => OabMonitorada::query()->with('usuario')->get()->sortBy(fn (OabMonitorada $oab): string => $oab->nomeExibido())->values(),
        ]);
    }

    public function show(Request $request, Publicacao $publicacao, SugestorPrazo $sugestor): View
    {
        $publicacao->load(['processo.responsaveis', 'prazo', 'processo.contatos', 'oabs.usuario']);

        // Número com outro formato: sugere o processo, vinculado só com confirmação.
        $sugerido = null;
        $numero = NumeroCnj::normalizar($publicacao->numero_processo_bruto);

        if ($publicacao->processo_id === null && $numero !== null) {
            $sugerido = Processo::query()->visiveisPara($request->user())->where('numero_cnj', $numero)->first();
        }

        // Sugestão de prazo: análise rápida automática
        $sugestaPrazo = null;
        $erroSugestao = null;

        try {
            if ($sugestor->temPrazoExistente($publicacao) === null) {
                $sugestaPrazo = $sugestor->analisarRapido($publicacao);
            }
        } catch (\Exception $e) {
            $erroSugestao = $e->getMessage();
        }

        return view('publicacoes.show', [
            'publicacao' => $publicacao,
            'anterior' => $this->vizinha($publicacao, $request->user(), true),
            'proxima' => $this->vizinha($publicacao, $request->user(), false),
            'sugerido' => $sugerido,
            'sugestaPrazo' => $sugestaPrazo,
            'erroSugestao' => $erroSugestao,
            'podeTratar' => $request->user()->can('publicacoes.editar') && $publicacao->podeSerTratadaPor($request->user()),
            'veProcesso' => $publicacao->processo === null || $publicacao->processo->visivelPara($request->user()),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'tiposPrazo' => TipoPrazo::cases(),
            'contagens' => TipoContagem::cases(),
            'tiposAudiencia' => TipoAudiencia::cases(),
            'modalidades' => ModalidadeAudiencia::cases(),
        ]);
    }

    public function vincular(Request $request, Publicacao $publicacao): RedirectResponse
    {
        $this->exigirEdicao($request->user(), $publicacao);

        $dados = $request->validateWithBag('vinculo', [
            'processo_id' => ['required', 'integer', Rule::exists('processos', 'id')->whereNull('deleted_at')],
        ], ['processo_id.required' => 'Escolha o processo.']);

        $processo = Processo::query()->findOrFail($dados['processo_id']);
        Gate::authorize('ver-registro', $processo);

        try {
            $this->publicacoes->vincular($publicacao, $processo);
        } catch (LogicException $erro) {
            return back()->withErrors(['processo_id' => $erro->getMessage()], 'vinculo');
        }

        return back()->with('status', 'Publicação vinculada ao processo.');
    }

    public function tratar(Request $request, Publicacao $publicacao): RedirectResponse
    {
        $this->exigirEdicao($request->user(), $publicacao);

        $usuarioAtivo = Rule::exists('users', 'id')->where('ativo', true);
        $dados = $request->validateWithBag('tratamento', [
            'com_prazo' => ['boolean'],
            'prazo.descricao' => ['exclude_unless:com_prazo,1', 'required', 'string', 'max:255'],
            'prazo.tipo' => ['exclude_unless:com_prazo,1', 'required', Rule::enum(TipoPrazo::class)],
            'prazo.data_inicio' => ['exclude_unless:com_prazo,1', 'required', 'date'],
            'prazo.dias' => ['exclude_unless:com_prazo,1', 'required', 'integer', 'min:0', 'max:3650'],
            'prazo.tipo_contagem' => ['exclude_unless:com_prazo,1', 'required', Rule::enum(TipoContagem::class)],
            'prazo.data_fim' => ['exclude_unless:com_prazo,1', 'nullable', 'date', 'after_or_equal:prazo.data_inicio'],
            'prazo.responsavel_id' => ['exclude_unless:com_prazo,1', 'required', 'integer', $usuarioAtivo],

            'com_tarefa' => ['boolean'],
            'tarefa.descricao' => ['exclude_unless:com_tarefa,1', 'required', 'string', 'max:255'],
            'tarefa.data' => ['exclude_unless:com_tarefa,1', 'required', 'date'],
            'tarefa.detalhes' => ['exclude_unless:com_tarefa,1', 'nullable', 'string', 'max:5000'],
            'tarefa.responsaveis' => ['exclude_unless:com_tarefa,1', 'required', 'array', 'min:1'],
            'tarefa.responsaveis.*' => ['exclude_unless:com_tarefa,1', 'integer', $usuarioAtivo],

            'com_audiencia' => ['boolean'],
            'audiencia.tipo' => ['exclude_unless:com_audiencia,1', 'required', Rule::enum(TipoAudiencia::class)],
            'audiencia.data_hora' => ['exclude_unless:com_audiencia,1', 'required', 'date'],
            'audiencia.modalidade' => ['exclude_unless:com_audiencia,1', 'required', Rule::enum(ModalidadeAudiencia::class)],
            'audiencia.local' => ['exclude_unless:com_audiencia,1', 'nullable', 'string', 'max:255'],
            'audiencia.link' => ['exclude_unless:com_audiencia,1', 'nullable', 'url:https', 'max:255'],
            'audiencia.responsaveis' => ['exclude_unless:com_audiencia,1', 'required', 'array', 'min:1'],
            'audiencia.responsaveis.*' => ['exclude_unless:com_audiencia,1', 'integer', $usuarioAtivo],

            'sem_acao' => ['boolean'],
        ], [
            'tarefa.responsaveis.required' => 'Escolha ao menos um responsável pela tarefa.',
            'audiencia.responsaveis.required' => 'Escolha ao menos um responsável pela audiência.',
        ], [
            'prazo.descricao' => 'descrição do prazo',
            'prazo.data_inicio' => 'início do prazo',
            'prazo.dias' => 'dias do prazo',
            'prazo.data_fim' => 'fim do prazo',
            'prazo.responsavel_id' => 'responsável pelo prazo',
            'tarefa.descricao' => 'descrição da tarefa',
            'tarefa.data' => 'data da tarefa',
            'audiencia.data_hora' => 'data e hora da audiência',
            'audiencia.link' => 'link da audiência',
        ]);

        try {
            $this->publicacoes->tratar($publicacao, [
                'prazo' => $request->boolean('com_prazo') ? $dados['prazo'] : null,
                'tarefa' => $request->boolean('com_tarefa') ? [...$dados['tarefa'], 'responsaveis' => array_values(array_unique(array_map('intval', $dados['tarefa']['responsaveis'])))] : null,
                'audiencia' => $request->boolean('com_audiencia') ? [...$dados['audiencia'], 'responsaveis' => array_values(array_unique(array_map('intval', $dados['audiencia']['responsaveis'])))] : null,
                'sem_acao' => $request->boolean('sem_acao'),
            ], $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['tratamento' => $erro->getMessage()], 'tratamento')->withInput();
        }

        return $this->irParaProxima($publicacao, $request->user(), 'Publicação tratada.');
    }

    /**
     * Sem motivo e sem volta (D-108).
     */
    public function descartar(Request $request, Publicacao $publicacao): RedirectResponse
    {
        $this->exigirEdicao($request->user(), $publicacao);

        try {
            $this->publicacoes->descartar($publicacao, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['tratamento' => $erro->getMessage()], 'tratamento');
        }

        return $this->irParaProxima($publicacao, $request->user(), 'Publicação descartada.');
    }

    /**
     * Toda publicação aparece na lista, também a de processo restrito
     * (decisão do administrador em 30/10/2026, D54). O processo continua
     * restrito; tratar fica com quem vê o processo ou recebe a OAB.
     *
     * @return Builder<Publicacao>
     */
    /**
     * Depois de tratar ou descartar, abre a próxima não tratada; sem outra, volta à lista.
     */
    private function irParaProxima(Publicacao $atual, User $usuario, string $mensagem): RedirectResponse
    {
        $proxima = $this->visiveis($usuario)
            ->where('situacao', SituacaoPublicacao::NaoTratada)
            ->where('id', '!=', $atual->id)
            ->orderByDesc('data_disponibilizacao')
            ->orderByDesc('id')
            ->first();

        $destino = $proxima !== null ? route('publicacoes.show', $proxima) : route('publicacoes.index');

        return redirect()->to($destino)->with('status', $mensagem);
    }

    /**
     * Publicação vizinha na ordem da lista (data mais recente primeiro): a anterior é a mais nova.
     */
    private function vizinha(Publicacao $atual, User $usuario, bool $anterior): ?Publicacao
    {
        $data = $atual->data_disponibilizacao?->toDateString();

        return $this->visiveis($usuario)
            ->where(function (Builder $consulta) use ($atual, $data, $anterior): void {
                $operador = $anterior ? '>' : '<';
                $consulta->whereDate('data_disponibilizacao', $operador, $data)
                    ->orWhere(fn (Builder $mesmoDia) => $mesmoDia->whereDate('data_disponibilizacao', $data)->where('id', $anterior ? '>' : '<', $atual->id));
            })
            ->orderBy('data_disponibilizacao', $anterior ? 'asc' : 'desc')
            ->orderBy('id', $anterior ? 'asc' : 'desc')
            ->first();
    }

    private function visiveis(User $usuario): Builder
    {
        return Publicacao::query();
    }

    /**
     * Filtros (D-110).
     *
     * @param  Builder<Publicacao>  $consulta
     * @param  array<string, mixed>  $filtros
     * @return Builder<Publicacao>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        $termo = trim((string) ($filtros['q'] ?? ''));
        $digitos = CpfCnpj::digitos($termo);
        $situacao = $filtros['situacao'] ?? 'nao_tratada';

        return $consulta
            ->when(mb_strlen($termo) >= 2, fn (Builder $busca) => $busca->where(function (Builder $texto) use ($termo, $digitos): void {
                $texto->where('conteudo', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $termo).'%');

                if (strlen($digitos) >= 4) {
                    $texto->orWhere('numero_processo_bruto', 'like', "%{$digitos}%")
                        ->orWhereHas('processo', fn (Builder $processo) => $processo->where('numero_cnj', 'like', "%{$digitos}%"));
                }
            }))
            ->when($filtros['de'] ?? null, fn (Builder $busca, string $de) => $busca->whereDate('data_disponibilizacao', '>=', $de))
            ->when($filtros['ate'] ?? null, fn (Builder $busca, string $ate) => $busca->whereDate('data_disponibilizacao', '<=', $ate))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $busca) => $busca->whereHas('processo.responsaveis', fn (Builder $responsaveis) => $responsaveis->whereIn('users.id', $filtros['responsavel'])))
            ->when($filtros['tipo'] ?? null, fn (Builder $busca, string $tipo) => $busca->where('tipo_ato', $tipo))
            ->when($filtros['vinculo'] ?? null, fn (Builder $busca, string $vinculo) => $busca->where('vinculo', $vinculo))
            ->when($filtros['tribunal'] ?? null, fn (Builder $busca, string $tribunal) => $busca->where('tribunal', $tribunal))
            ->when(filled($filtros['oab'] ?? null), fn (Builder $busca) => $this->filtrarPorOabs($busca, (array) $filtros['oab']))
            ->when($situacao !== 'todas', fn (Builder $busca) => $busca->where('situacao', $situacao));
    }

    /**
     * Publicações de uma ou mais OABs (ids marcados), ou das OABs que o usuário recebe ("minhas").
     *
     * @param  Builder<Publicacao>  $consulta
     * @param  list<string>  $oabs
     */
    private function filtrarPorOabs(Builder $consulta, array $oabs): void
    {
        $ids = array_values(array_filter(array_map('intval', $oabs), fn (int $id): bool => $id > 0));
        $minhas = in_array('minhas', $oabs, true);

        $consulta->where(function (Builder $busca) use ($ids, $minhas): void {
            if ($ids !== []) {
                $busca->orWhereHas('oabs', fn (Builder $oabs) => $oabs->whereKey($ids));
            }

            if ($minhas) {
                $busca->orWhereHas('oabs.destinatarios', fn (Builder $destinatarios) => $destinatarios->whereKey(auth()->id()));
            }
        });
    }

    /**
     * @param  Builder<Publicacao>  $consulta
     */
    private function exportar(string $formato, Builder $consulta): Response|StreamedResponse|BinaryFileResponse
    {
        $linhas = $consulta->get()->map(fn (Publicacao $publicacao): array => [
            $publicacao->data_disponibilizacao?->format('d/m/Y'),
            $publicacao->tribunal,
            $publicacao->orgao,
            $publicacao->tipo_ato,
            $publicacao->processo?->numeroCnjFormatado() ?? NumeroCnj::formatar($publicacao->numero_processo_bruto) ?? $publicacao->numero_processo_bruto,
            $publicacao->situacao->rotulo(),
            $publicacao->conteudo,
        ])->all();

        return Exportacao::responder($formato, 'publicacoes-'.now()->format('Y-m-d-His'), 'Publicações', ['Disponibilização', 'Tribunal', 'Órgão', 'Tipo', 'Processo', 'Situação', 'Conteúdo'], $linhas);
    }

    /**
     * Grava as etiquetas da publicação. Quem pode tratar a publicação pode etiquetá-la.
     */
    public function etiquetas(Request $request, Publicacao $publicacao): RedirectResponse
    {
        $this->exigirEdicao($request->user(), $publicacao);

        Etiqueta::sincronizar($publicacao, $request);

        return back()->with('status', 'Etiquetas salvas.');
    }

    private function exigirEdicao(User $usuario, Publicacao $publicacao): void
    {
        Gate::forUser($usuario)->authorize('publicacoes.editar');

        if (! $publicacao->podeSerTratadaPor($usuario)) {
            throw new AuthorizationException('Esta publicação é de um processo restrito. Trata quem vê o processo ou recebe a OAB dela.');
        }
    }
}
