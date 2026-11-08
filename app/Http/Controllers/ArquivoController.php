<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Models\LogAuditoria;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\Auditoria;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use App\Services\RegistrosAcesso;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Documentos › Arquivos (D02; especificação 8.1, 8.3 e 8.6; D58): navegar
 * na pasta do cliente ou do processo, abrir no Office Online, baixar, ver
 * versões e enviar direto ao OneDrive. Ninguém exclui pelo sistema; enviar
 * com o mesmo nome sobrescreve, e o OneDrive guarda a versão anterior.
 *
 * Toda pasta pedida precisa estar dentro da pasta do cliente ou do processo
 * escolhido (ou da raiz, para Administrador e Advogado Principal).
 */
class ArquivoController extends Controller
{
    public function __construct(private OneDrive $onedrive, private PastasOneDrive $pastas, private AcessoArquivos $acesso) {}

    public function index(Request $request, RegistrosAcesso $acessos): View
    {
        $usuario = $request->user();
        [$entidade, $tipo] = $this->entidade($request);

        if ($entidade instanceof Contato) {
            try {
                $this->pastas->vincularAutomatico($entidade, $request->user()->id);
            } catch (\Throwable) {
                // Sem OneDrive ou sem resposta: a tela segue como antes.
            }
        }

        $dados = [
            'pronto' => $this->pastas->pronto(),
            'armazenamento' => $this->pastas->pronto() ? $this->armazenamentoDaConta() : null,
            'somenteLeitura' => $this->onedrive->somenteLeitura(),
            'veRaiz' => $this->veRaiz($usuario),
            'entidade' => $entidade,
            'tipo' => $tipo,
            'base' => null,
            'atual' => null,
            'itens' => [],
            'erro' => null,
            'caminho' => [],
            'estruturais' => [],
            'raizVirtual' => false,
            'areas' => Area::query()->whereNotNull('pasta_prefixo')->orderBy('nome')->get(['id', 'nome']),
            'contexto' => array_filter(['contato' => $tipo === 'contato' ? $entidade?->codigo_publico : null, 'processo' => $tipo === 'processo' ? $entidade?->codigo_publico : null]),
            'pastasDaEntidade' => $entidade !== null ? $this->pastas->pastasDe($entidade) : collect(),
            // Modo de associar: o administrador navega e escolhe a pasta deste cliente ou processo.
            'associando' => $entidade !== null && $request->boolean('associar') && $this->veRaiz($usuario),
        ];

        if ($dados['associando']) {
            // Os links da navegação continuam no modo de associar.
            $dados['contexto']['associar'] = 1;
        }

        if (! $dados['pronto']) {
            return view('arquivos.index', $dados);
        }

        if ($entidade instanceof Processo) {
            // Processo restrito: confere e registra o acesso (núcleo D-66, D-67).
            $acessos->abrir($entidade, $usuario);
        }

        try {
            $raiz = $this->acesso->raiz();
            $inicio = $entidade !== null && ! $dados['associando'] ? $dados['pastasDaEntidade']->first()?->item_id : $raiz;

            if ($inicio === null) {
                // Cliente ou processo ainda sem pasta: a tela oferece criar.
                return view('arquivos.index', $dados);
            }

            $pasta = (string) $request->query('pasta', $inicio);
            $caminho = $this->acesso->caminho($usuario, $pasta);

            if ($caminho === null) {
                // Mostra o motivo específico na própria tela de arquivos, em vez de uma página de erro.
                return view('arquivos.index', [...$dados, 'erroPasta' => $this->acesso->motivoSemAcesso($usuario, $pasta)]);
            }

            $dados['base'] = $raiz;
            $dados['caminho'] = $caminho;
            $dados['atual'] = end($caminho);
            $dados['raizVirtual'] = $pasta === $raiz && ! $this->acesso->veTudo($usuario);
            $itens = $this->acesso->itens($usuario, $pasta);
            usort($itens, fn (array $a, array $b): int => [isset($b['folder']), mb_strtolower($a['name'])] <=> [isset($a['folder']), mb_strtolower($b['name'])]);
            $dados['itens'] = $itens;
            $dados['estruturais'] = array_values(array_map(fn (array $item): string => $item['id'], array_filter($itens, fn (array $item): bool => $dados['raizVirtual'] || $this->estrutural($item['id'], $item['name']))));
        } catch (OneDriveException $erro) {
            $dados['erro'] = $erro->getMessage();
        }

        return view('arquivos.index', $dados);
    }

    /**
     * Download pelo endereço do próprio OneDrive: o arquivo não passa pelo servidor.
     */
    public function baixar(Request $request): RedirectResponse
    {
        $item = $this->itemPermitido($request);

        return redirect()->away($this->onedrive->urlDeDownload($item));
    }

    public function versoes(Request $request): View
    {
        $item = $this->itemPermitido($request);

        return view('arquivos.versoes', [
            'arquivo' => $this->onedrive->dados($item),
            'versoes' => $this->onedrive->versoes($item),
            'voltar' => route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $request->query('pasta')]),
        ]);
    }

    /**
     * Abre a sessão de envio. O navegador manda o arquivo direto ao OneDrive.
     */
    public function sessao(Request $request): JsonResponse
    {
        Gate::authorize('documentos.criar');

        $dados = $request->validate(['pasta' => ['required', 'string', 'max:200'], 'nome' => ['required', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['pasta']);
        $nome = PastasOneDrive::nomeDePasta($dados['nome']);

        try {
            $existente = $this->onedrive->filhoPorNome($dados['pasta'], $nome);

            if ($existente !== null && isset($existente['folder'])) {
                return response()->json(['erro' => 'Já existe uma pasta com esse nome aqui.'], 422);
            }

            return response()->json([
                'url' => $this->onedrive->sessaoDeUpload($dados['pasta'], $nome),
                'nome' => $nome,
                'sobrescreve' => $existente !== null,
                'existente' => $existente !== null ? ['tamanho' => (int) ($existente['size'] ?? 0), 'modificado' => isset($existente['lastModifiedDateTime']) ? Carbon::parse($existente['lastModifiedDateTime'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') : null] : null,
            ]);
        } catch (OneDriveException $erro) {
            return response()->json(['erro' => $erro->getMessage()], 422);
        }
    }

    /**
     * Depois do envio: registra na auditoria, inclusive a sobrescrita (especificação 8.6).
     */
    public function concluido(Request $request, Auditoria $auditoria): RedirectResponse
    {
        Gate::authorize('documentos.criar');

        $dados = $request->validate(['pasta' => ['required', 'string', 'max:200'], 'nome' => ['required', 'string', 'max:200'], 'sobrescreveu' => ['boolean']]);
        $this->exigirPastaPermitida($request, $dados['pasta']);

        $auditoria->registrar(
            acao: $request->boolean('sobrescreveu') ? AcaoAuditoria::Editar : AcaoAuditoria::Criar,
            entidade: 'onedrive',
            dadosDepois: ['arquivo' => $dados['nome'], 'pasta' => $dados['pasta'], 'sobrescreveu' => $request->boolean('sobrescreveu')],
        );

        return redirect()->route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta']])
            ->with('status', $request->boolean('sobrescreveu') ? "\"{$dados['nome']}\" sobrescrito. A versão anterior ficou no OneDrive." : "\"{$dados['nome']}\" enviado.");
    }

    /**
     * Abre o arquivo dentro do Holocron, pela pré-visualização do OneDrive.
     */
    public function abrir(Request $request): View
    {
        $item = $this->itemPermitido($request);

        try {
            $url = $this->onedrive->preVisualizacao($item);
            $erro = null;
        } catch (OneDriveException $falha) {
            $url = null;
            $erro = $falha->getMessage();
        }

        return view('arquivos.abrir', [
            'arquivo' => $this->onedrive->dados($item),
            'url' => $url,
            'erro' => $erro,
            'contexto' => $this->contextoDaRequisicao($request),
            'voltar' => route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $request->query('pasta')]),
        ]);
    }

    /**
     * Subpastas para a árvore do explorador (só pastas, dentro da base permitida).
     */
    public function pastas(Request $request): JsonResponse
    {
        $pasta = (string) $request->query('pasta');
        abort_if($pasta === '', 404);
        // A raiz virtual (para quem não é administrador) só lista as pastas que a pessoa pode ver: não precisa de checagem extra.
        if (! ($pasta === $this->acesso->raiz() && ! $this->acesso->veTudo($request->user()))) {
            $this->exigirPastaPermitida($request, $pasta, leitura: true);
        }

        try {
            $filhas = array_values(array_filter($this->acesso->itens($request->user(), $pasta), fn (array $item): bool => isset($item['folder'])));
        } catch (OneDriveException $erro) {
            return response()->json(['erro' => $erro->getMessage()], 422);
        }

        usort($filhas, fn (array $a, array $b): int => mb_strtolower($a['name']) <=> mb_strtolower($b['name']));

        return response()->json(array_map(fn (array $item): array => [
            'id' => $item['id'],
            'nome' => $item['name'],
            'temFilhas' => ($item['folder']['childCount'] ?? 0) > 0,
        ], $filhas));
    }

    public function mover(Request $request, Auditoria $auditoria): RedirectResponse
    {
        Gate::authorize('documentos.editar');
        $dados = $request->validate(['item' => ['required', 'string', 'max:200'], 'destino' => ['required', 'string', 'max:200'], 'pasta' => ['nullable', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['item']);
        $this->exigirPastaPermitida($request, $dados['destino']);

        try {
            $this->exigirNaoEstrutural($dados['item']);

            if ($this->onedrive->dentroDe($dados['destino'], $dados['item'])) {
                throw new OneDriveException('Uma pasta não pode ir para dentro dela mesma.');
            }

            $movido = $this->onedrive->mover($dados['item'], $dados['destino']);
        } catch (OneDriveException $erro) {
            return redirect()->route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta'] ?? null])->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $auditoria->registrar(acao: AcaoAuditoria::Editar, entidade: 'onedrive', dadosAntes: ['item' => $dados['item'], 'pasta' => $dados['pasta'] ?? null], dadosDepois: ['item' => $dados['item'], 'pasta' => $dados['destino'], 'nome' => $movido['name'] ?? null]);

        return redirect()->route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta'] ?? $dados['destino']])->with('status', '"'.($movido['name'] ?? 'Item').'" movido.');
    }

    /**
     * Move ou copia vários itens marcados para a mesma pasta. Cada item é tratado sozinho: um erro não para os outros.
     */
    public function moverLote(Request $request, Auditoria $auditoria): RedirectResponse
    {
        return $this->operarEmLote($request, $auditoria, 'mover');
    }

    public function copiarLote(Request $request, Auditoria $auditoria): RedirectResponse
    {
        return $this->operarEmLote($request, $auditoria, 'copiar');
    }

    private function operarEmLote(Request $request, Auditoria $auditoria, string $operacao): RedirectResponse
    {
        Gate::authorize('documentos.editar');
        $dados = $request->validate([
            'itens' => ['required', 'array', 'min:1', 'max:200'],
            'itens.*' => ['required', 'string', 'max:200'],
            'destino' => ['required', 'string', 'max:200'],
            'pasta' => ['nullable', 'string', 'max:200'],
        ]);
        $this->exigirPastaPermitida($request, $dados['destino']);

        $feitos = 0;
        $erros = [];

        foreach (array_values(array_unique($dados['itens'])) as $item) {
            try {
                $this->exigirPastaPermitida($request, $item);
                $this->exigirNaoEstrutural($item);

                if ($this->onedrive->dentroDe($dados['destino'], $item)) {
                    throw new OneDriveException('Uma pasta não pode ir para dentro dela mesma.');
                }

                $operacao === 'mover'
                    ? $this->onedrive->mover($item, $dados['destino'])
                    : $this->onedrive->copiar($item, $dados['destino']);
                $feitos++;

                $auditoria->registrar(acao: AcaoAuditoria::Editar, entidade: 'onedrive', dadosAntes: ['item' => $item, 'pasta' => $dados['pasta'] ?? null], dadosDepois: ['operacao' => $operacao, 'item' => $item, 'destino' => $dados['destino']]);
            } catch (OneDriveException|AuthorizationException $erro) {
                $erros[] = $erro->getMessage();
            }
        }

        $rotulo = $operacao === 'mover' ? 'movido(s)' : 'copiado(s)';
        $voltar = redirect()->route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta'] ?? $dados['destino']]);

        if ($erros !== []) {
            return $voltar->withErrors(['onedrive' => "{$feitos} item(ns) {$rotulo}. Não foi possível com ".count($erros).': '.implode(' ', array_unique($erros))]);
        }

        return $voltar->with('status', "{$feitos} item(ns) {$rotulo}".($operacao === 'copiar' ? '. A cópia pode levar alguns segundos para aparecer.' : '.'));
    }

    public function renomear(Request $request, Auditoria $auditoria): RedirectResponse
    {
        Gate::authorize('documentos.editar');
        $dados = $request->validate(['item' => ['required', 'string', 'max:200'], 'nome' => ['required', 'string', 'max:200'], 'pasta' => ['nullable', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['item']);
        $voltar = route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta'] ?? null]);

        try {
            $this->exigirNaoEstrutural($dados['item'], permitirSubpastasDeCliente: true);
            $antes = $this->onedrive->dados($dados['item'])['name'] ?? null;
            $novo = $this->onedrive->renomear($dados['item'], PastasOneDrive::nomeDePasta($dados['nome']));
        } catch (OneDriveException $erro) {
            return redirect()->to($voltar)->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $auditoria->registrar(acao: AcaoAuditoria::Editar, entidade: 'onedrive', dadosAntes: ['item' => $dados['item'], 'nome' => $antes], dadosDepois: ['item' => $dados['item'], 'nome' => $novo['name'] ?? null]);

        return redirect()->to($voltar)->with('status', "Renomeado para \"{$novo['name']}\".");
    }

    public function novaPasta(Request $request, Auditoria $auditoria): RedirectResponse
    {
        Gate::authorize('documentos.criar');
        $dados = $request->validate(['pasta' => ['required', 'string', 'max:200'], 'nome' => ['required', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['pasta']);
        $voltar = route('arquivos.index', [...$this->contextoDaRequisicao($request), 'pasta' => $dados['pasta']]);

        try {
            $nova = $this->onedrive->garantirPasta($dados['pasta'], PastasOneDrive::nomeDePasta($dados['nome']));
        } catch (OneDriveException $erro) {
            return redirect()->to($voltar)->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $auditoria->registrar(acao: AcaoAuditoria::Criar, entidade: 'onedrive', dadosDepois: ['pasta_criada' => $nova['name'], 'em' => $dados['pasta']]);

        return redirect()->to($voltar)->with('status', "Pasta \"{$nova['name']}\" pronta.");
    }

    /**
     * Cria (ou reaproveita) uma subpasta e devolve o id: usado pelo upload de pasta, que
     * precisa do id de cada nível para enviar os arquivos na estrutura original.
     */
    public function pastaJson(Request $request, Auditoria $auditoria): JsonResponse
    {
        Gate::authorize('documentos.criar');
        $dados = $request->validate(['pasta' => ['required', 'string', 'max:200'], 'nome' => ['required', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['pasta']);

        try {
            $nova = $this->onedrive->garantirPasta($dados['pasta'], PastasOneDrive::nomeDePasta($dados['nome']));
        } catch (OneDriveException $erro) {
            return response()->json(['erro' => $erro->getMessage()], 422);
        }

        $auditoria->registrar(acao: AcaoAuditoria::Criar, entidade: 'onedrive', dadosDepois: ['pasta_criada' => $nova['name'], 'em' => $dados['pasta']]);

        return response()->json(['id' => $nova['id'], 'nome' => $nova['name']]);
    }

    /**
     * A estrutura não muda por aqui: raiz, PROCESSOS, pastas das áreas e as
     * pastas ligadas a clientes e processos (os vínculos dependem delas).
     */
    private function exigirNaoEstrutural(string $itemId, bool $permitirSubpastasDeCliente = false): void
    {
        $nome = (string) ($this->onedrive->dados($itemId)['name'] ?? '');

        // Renomear: a pasta principal do cliente é protegida, mas as subpastas dele podem ser renomeadas.
        if ($permitirSubpastasDeCliente && PastaOneDrive::query()
            ->where('item_id', $itemId)
            ->where('referencia_type', (new Contato)->getMorphClass())
            ->whereNotIn('tipo', [PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR])
            ->exists()) {
            return;
        }

        if ($this->estrutural($itemId, $nome)) {
            throw new OneDriveException("\"{$nome}\" faz parte da estrutura do escritório (raiz, PROCESSOS, área, cliente ou processo) e não é movida nem renomeada pelo Holocron.");
        }
    }

    /**
     * @var array{ids: array<string, true>, nomes: array<string, true>}|null
     */
    private ?array $estrutura = null;

    private function estrutural(string $itemId, string $nome): bool
    {
        $this->estrutura ??= [
            'ids' => PastaOneDrive::query()->pluck('item_id')->push(ConexaoOneDrive::atual()?->raiz_item_id)->filter()->flip()->map(fn (): bool => true)->all(),
            'nomes' => Area::query()->whereNotNull('pasta_nome')->pluck('pasta_nome')->push(PastasOneDrive::PASTA_PROCESSOS)->map(fn (string $n): string => mb_strtolower($n))->flip()->map(fn (): bool => true)->all(),
        ];

        return isset($this->estrutura['ids'][$itemId]) || isset($this->estrutura['nomes'][mb_strtolower($nome)]);
    }

    /**
     * Compartilhar pasta ou arquivo: links e pessoas com acesso (D59). Só
     * Administrador e Advogado Principal, porque são arquivos de clientes.
     */
    public function compartilhar(Request $request): View
    {
        $this->exigirQuemCompartilha($request->user());
        $item = $this->itemPermitido($request);

        try {
            $acessos = $this->onedrive->compartilhamentos($item);
            $erro = null;
        } catch (OneDriveException $falha) {
            $acessos = [];
            $erro = $falha->getMessage();
        }

        return view('arquivos.compartilhar', [
            'arquivo' => $this->onedrive->dados($item),
            'acessos' => $acessos,
            'erro' => $erro,
            'contexto' => $this->contextoDaRequisicao($request),
            'pasta' => $request->query('pasta'),
            'somenteLeitura' => $this->onedrive->somenteLeitura(),
        ]);
    }

    public function criarCompartilhamento(Request $request, Auditoria $auditoria): RedirectResponse
    {
        $this->exigirQuemCompartilha($request->user());

        $dados = $request->validate([
            'item' => ['required', 'string', 'max:200'],
            'pasta' => ['nullable', 'string', 'max:200'],
            'forma' => ['required', 'in:link,pessoas'],
            'permissao' => ['required', 'in:leitura,escrita'],
            'escopo' => ['nullable', 'required_if:forma,link', 'in:anonymous,organization'],
            'emails' => ['nullable', 'required_if:forma,pessoas', 'string', 'max:2000'],
            'mensagem' => ['nullable', 'string', 'max:1000'],
        ], ['emails.required_if' => 'Informe ao menos um e-mail.']);

        $this->exigirPastaPermitida($request, $dados['item']);
        $voltar = route('arquivos.compartilhar', [...$this->contextoDaRequisicao($request), 'item' => $dados['item'], 'pasta' => $dados['pasta'] ?? null]);

        try {
            if ($dados['forma'] === 'link') {
                $link = $this->onedrive->criarLink($dados['item'], $dados['permissao'] === 'escrita' ? 'edit' : 'view', $dados['escopo']);
                $registro = ['link' => $link, 'permissao' => $dados['permissao'], 'escopo' => $dados['escopo']];
            } else {
                $emails = collect(preg_split('/[\s,;]+/', (string) $dados['emails']))->filter()->map(fn (string $email): string => mb_strtolower(trim($email)))->unique()->values();

                if ($emails->contains(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
                    throw ValidationException::withMessages(['emails' => 'Confira os e-mails: um deles não é válido.']);
                }

                $this->onedrive->convidar($dados['item'], $emails->all(), $dados['permissao'] === 'escrita' ? 'write' : 'read', $dados['mensagem'] ?? null);
                $registro = ['pessoas' => $emails->all(), 'permissao' => $dados['permissao']];
            }
        } catch (OneDriveException $erro) {
            return redirect()->to($voltar)->withErrors(['onedrive' => $erro->getMessage()])->withInput();
        }

        $auditoria->registrar(acao: AcaoAuditoria::Editar, entidade: 'onedrive', dadosDepois: ['compartilhado' => $dados['item'], ...$registro]);

        return redirect()->to($voltar)
            ->with('status', $dados['forma'] === 'link' ? 'Link criado. Copie abaixo.' : 'Convite enviado pelo OneDrive.')
            ->with('link_novo', $registro['link'] ?? null);
    }

    /**
     * Desativa o link ou o convite: só corta o acesso, não apaga nada.
     */
    public function desativarCompartilhamento(Request $request, Auditoria $auditoria): RedirectResponse
    {
        $this->exigirQuemCompartilha($request->user());
        $dados = $request->validate(['item' => ['required', 'string', 'max:200'], 'permissao' => ['required', 'string', 'max:200'], 'pasta' => ['nullable', 'string', 'max:200']]);
        $this->exigirPastaPermitida($request, $dados['item']);
        $voltar = route('arquivos.compartilhar', [...$this->contextoDaRequisicao($request), 'item' => $dados['item'], 'pasta' => $dados['pasta'] ?? null]);

        try {
            $this->onedrive->desativarCompartilhamento($dados['item'], $dados['permissao']);
        } catch (OneDriveException $erro) {
            return redirect()->to($voltar)->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $auditoria->registrar(acao: AcaoAuditoria::Editar, entidade: 'onedrive', dadosAntes: ['compartilhado' => $dados['item'], 'permissao' => $dados['permissao']], dadosDepois: ['compartilhamento' => 'desativado']);

        return redirect()->to($voltar)->with('status', 'Acesso desativado.');
    }

    private function exigirQuemCompartilha(User $usuario): void
    {
        if (! $this->veRaiz($usuario) && ! $usuario->can('documentos.editar')) {
            throw new AuthorizationException('Você não tem permissão para compartilhar pastas e arquivos.');
        }
    }

    /**
     * Cria a pasta do cliente (na área escolhida) ou do processo, quando ainda não existe.
     */
    public function criarPasta(Request $request): RedirectResponse
    {
        Gate::authorize('documentos.criar');
        [$entidade] = $this->entidade($request);
        abort_if($entidade === null, 404);

        try {
            if ($entidade instanceof Processo) {
                Gate::authorize('ver-registro', $entidade);
                $this->pastas->pastaDoProcesso($entidade, $request->user()->id);
            } else {
                $area = Area::query()->whereNotNull('pasta_prefixo')->findOrFail((int) $request->input('area_id'));
                $this->pastas->pastaDoCliente($entidade, $area, $request->user()->id);
            }
        } catch (OneDriveException $erro) {
            return back()->withErrors(['onedrive' => $erro->getMessage()]);
        }

        return redirect()->route('arquivos.index', $this->contextoDaRequisicao($request))->with('status', 'Pasta criada no OneDrive.');
    }

    /**
     * @return array{0: Contato|Processo|null, 1: ?string}
     */
    /**
     * Associa uma pasta existente ao cliente ou processo, como atual ou anterior.
     */
    public function associar(Request $request): RedirectResponse
    {
        $dados = $request->validate(['item' => ['required', 'string', 'max:200'], 'atual' => ['nullable', 'boolean']]);
        [$entidade] = $this->entidadeAdministrada($request);

        try {
            $pasta = $this->pastas->associar($entidade, $dados['item'], $request->boolean('atual'), $request->user()->id);
        } catch (OneDriveException $erro) {
            return back()->withErrors(['arquivos' => $erro->getMessage()]);
        }

        return redirect()->route('arquivos.index', $this->contextoDaRequisicao($request))
            ->with('status', "Pasta {$pasta->nome} associada".($pasta->tipo === PastaOneDrive::PRINCIPAL ? ' como atual.' : '.'));
    }

    public function tornarAtual(Request $request, PastaOneDrive $pasta): RedirectResponse
    {
        [$entidade] = $this->entidadeAdministrada($request);
        abort_unless($pasta->referencia_type === $entidade->getMorphClass() && $pasta->referencia_id === $entidade->getKey(), 404);

        $this->pastas->tornarAtual($pasta);

        return redirect()->route('arquivos.index', $this->contextoDaRequisicao($request))->with('status', "{$pasta->nome} agora é a pasta atual.");
    }

    public function desassociar(Request $request, PastaOneDrive $pasta): RedirectResponse
    {
        [$entidade] = $this->entidadeAdministrada($request);
        abort_unless($pasta->referencia_type === $entidade->getMorphClass() && $pasta->referencia_id === $entidade->getKey(), 404);

        $this->pastas->desassociar($pasta);

        return redirect()->route('arquivos.index', $this->contextoDaRequisicao($request))->with('status', "Pasta {$pasta->nome} desassociada. Ela continua no OneDrive.");
    }

    /**
     * Cliente ou processo da requisição, só para quem vê toda a raiz.
     *
     * @return array{0: Contato|Processo, 1: string}
     */
    private function entidadeAdministrada(Request $request): array
    {
        if (! $this->veRaiz($request->user())) {
            throw new AuthorizationException('Só o administrador associa pastas.');
        }

        [$entidade, $tipo] = $this->entidade($request);
        abort_if($entidade === null, 404);

        return [$entidade, $tipo];
    }

    private function entidade(Request $request): array
    {
        // Link único da pasta: sem processo nem contato na URL, descobre o dono pela própria pasta.
        if (blank($request->input('processo')) && blank($request->input('contato')) && filled($request->query('pasta'))) {
            $pasta = PastaOneDrive::query()
                ->where('item_id', $request->query('pasta'))
                ->whereIn('tipo', [PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR])
                ->first();

            if ($pasta?->referencia instanceof Processo) {
                $request->merge(['processo' => $pasta->referencia->codigo_publico]);
            } elseif ($pasta?->referencia instanceof Contato) {
                $request->merge(['contato' => $pasta->referencia->codigo_publico]);
            }
        }

        // Vindo do seletor da tela (id), troca pelo código público.
        if (filled($request->query('processo_id'))) {
            $request->merge(['processo' => Processo::query()->findOrFail((int) $request->query('processo_id'))->codigo_publico]);
        } elseif (filled($request->query('contato_id'))) {
            $request->merge(['contato' => Contato::query()->findOrFail((int) $request->query('contato_id'))->codigo_publico]);
        }

        if (filled($request->input('processo'))) {
            return [Processo::query()->where('codigo_publico', $request->input('processo'))->firstOrFail(), 'processo'];
        }

        if (filled($request->input('contato'))) {
            return [Contato::query()->where('codigo_publico', $request->input('contato'))->firstOrFail(), 'contato'];
        }

        return [null, null];
    }

    private function veRaiz(User $usuario): bool
    {
        return $this->acesso->veTudo($usuario);
    }

    /**
     * Confere o acesso à pasta ou ao item (D60). A raiz de quem não vê tudo
     * só se lista (leitura): não recebe envios, pastas nem itens movidos.
     */
    /**
     * Rótulo de compartilhamento para a coluna da lista: Privado, N pessoas ou Link externo.
     * Só responde por itens que o usuário pode ver.
     */
    public function compartilhamentoLote(Request $request): JsonResponse
    {
        $dados = $request->validate(['itens' => ['required', 'array', 'min:1', 'max:20'], 'itens.*' => ['required', 'string', 'max:200']]);

        foreach ($dados['itens'] as $item) {
            $this->exigirPastaPermitida($request, $item, leitura: true);
        }

        try {
            $resumos = $this->onedrive->compartilhamentoEmLote($dados['itens']);
        } catch (OneDriveException $erro) {
            return response()->json(['erro' => $erro->getMessage()], 422);
        }

        $rotulos = [];

        foreach ($dados['itens'] as $item) {
            $resumo = $resumos[$item] ?? null;

            $rotulos[$item] = match (true) {
                $resumo === null => '—',
                $resumo['links'] > 0 => 'Link externo',
                $resumo['pessoas'] > 0 => $resumo['pessoas'].($resumo['pessoas'] === 1 ? ' pessoa' : ' pessoas'),
                default => 'Privado',
            };
        }

        return response()->json(['rotulos' => $rotulos]);
    }

    /**
     * Uso do espaço para o rodapé da barra lateral. Falha do Graph não derruba a tela: some o rodapé.
     *
     * @return array{percentual: float, usado_texto: string, total_texto: string}|null
     */
    private function armazenamentoDaConta(): ?array
    {
        try {
            $cota = $this->onedrive->armazenamento();
        } catch (OneDriveException) {
            return null;
        }

        if ($cota === null || $cota['total'] <= 0) {
            return null;
        }

        return [
            'percentual' => min(100.0, round($cota['usado'] / $cota['total'] * 100, 1)),
            'usado_texto' => $this->tamanhoLegivel($cota['usado']),
            'total_texto' => $this->tamanhoLegivel($cota['total']),
        ];
    }

    private function tamanhoLegivel(int $bytes): string
    {
        $tera = 1024 ** 4;
        $giga = 1024 ** 3;

        if ($bytes >= $tera) {
            return str_replace('.', ',', number_format($bytes / $tera, 1, '.', '')).' TB';
        }

        return str_replace('.', ',', number_format($bytes / $giga, 1, '.', '')).' GB';
    }

    /**
     * Texto da atividade no painel: o que foi feito e com qual item (ex.: Criou "24.10").
     */
    private function rotuloAtividade(LogAuditoria $registro): string
    {
        $acao = $registro->acao instanceof \BackedEnum ? $registro->acao->value : (string) $registro->acao;
        $dados = $registro->dados_depois ?? [];
        $nome = $dados['pasta_criada'] ?? $dados['arquivo'] ?? $dados['nome'] ?? null;

        $rotulo = match ($acao) {
            'criar' => 'Criou',
            'editar' => 'Alterou',
            default => ucfirst($acao),
        };

        return $nome ? $rotulo.' “'.$nome.'”' : $rotulo;
    }

    /**
     * Dados do painel de detalhes: quem tem acesso ao item e as últimas ações registradas nele.
     */
    public function detalhes(Request $request): JsonResponse
    {
        $item = $this->itemPermitido($request);

        $pessoas = array_map(fn (array $permissao): array => [
            'nome' => $permissao['grantedToV2']['user']['displayName'] ?? $permissao['grantedTo']['user']['displayName'] ?? (isset($permissao['link']) ? 'Link de acesso' : 'Pessoa'),
            'permissao' => in_array('write', $permissao['roles'] ?? [], true) ? 'Pode editar' : 'Pode visualizar',
        ], $this->onedrive->compartilhamentos($item));

        $atividade = LogAuditoria::query()
            ->where('entidade', 'onedrive')
            ->latest('criado_em')
            ->limit(300)
            ->get()
            ->filter(fn (LogAuditoria $registro): bool => str_contains((string) json_encode([$registro->dados_antes, $registro->dados_depois]), $item))
            ->take(10)
            ->map(fn (LogAuditoria $registro): array => [
                'acao' => $this->rotuloAtividade($registro),
                'quando' => $registro->criado_em?->timezone('America/Sao_Paulo')->format('d/m/Y H:i'),
            ])
            ->values()
            ->all();

        return response()->json(['pessoas' => $pessoas, 'atividade' => $atividade]);
    }

    private function exigirPastaPermitida(Request $request, string $pasta, bool $leitura = false): void
    {
        [$entidade] = $this->entidade($request);
        $usuario = $request->user();

        if ($entidade instanceof Processo && ! $entidade->visivelPara($usuario)) {
            throw new AuthorizationException('Este processo é restrito.');
        }

        if (! $leitura && $pasta === $this->acesso->raiz() && ! $this->acesso->veTudo($usuario)) {
            throw new AuthorizationException('Só o administrador e o advogado principal mexem na pasta raiz.');
        }

        if ($this->acesso->caminho($usuario, $pasta) === null) {
            throw new AuthorizationException($this->acesso->motivoSemAcesso($usuario, $pasta));
        }
    }

    private function itemPermitido(Request $request): string
    {
        $item = (string) $request->query('item');
        abort_if($item === '', 404);
        $this->exigirPastaPermitida($request, $item, leitura: true);

        return $item;
    }

    /**
     * @return array<string, string>
     */
    private function contextoDaRequisicao(Request $request): array
    {
        return array_filter(['contato' => $request->input('contato'), 'processo' => $request->input('processo')]);
    }
}
