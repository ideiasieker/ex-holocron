<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\DirecaoEmail;
use App\Enums\Perfil;
use App\Events\MensagemInternaRecebida;
use App\Models\CaixaEmail;
use App\Models\ContatoEmail;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Models\MensagemAnexo;
use App\Models\MensagemInterna;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\Auditoria;
use App\Services\Email\EnvioEmail;
use App\Services\Emails;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use App\Support\Avisos;
use App\Support\Exportacao;
use App\Support\NumeroCnj;
use App\Support\OrdenarLista;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mensagens › Internas (G2; D26 a D28). Cada conversa começa numa mensagem e
 * segue pelas respostas. Quem participa vê; o administrador vê qualquer
 * conversa, com registro na auditoria. A sugestão de processo pelo número CNJ
 * só vale depois de confirmada. Webmail entra na Fase 4.
 */
class MensagemController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $usuario = $request->user();
        // Mensagens internas numa página só (recebidas e enviadas juntas). Links antigos continuam válidos.
        $abaPedida = (string) $request->query('aba', 'internas');
        // O widget flutuante (embed) mostra só as mensagens internas.
        $aba = $abaPedida === 'email' && ! $request->boolean('embed') ? 'email' : 'internas';

        // E-mail: cada um vê os próprios aliases; o administrador vê todos (D26, D28).
        if ($aba === 'email') {
            $pasta = in_array($request->query('pasta'), ['recebidos', 'enviados', 'lixeira'], true) ? $request->query('pasta') : 'recebidos';

            // Filtros: usuário, conta (caixa), período e texto. O administrador vê todas as caixas e pode filtrar por usuário.
            $filtros = $request->validate([
                'usuario' => ['nullable', 'integer'],
                'caixa' => ['nullable', 'integer'],
                'de' => ['nullable', 'date'],
                'ate' => ['nullable', 'date', 'after_or_equal:de'],
                'q' => ['nullable', 'string', 'max:100'],
                'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            ]);
            $termoEmail = trim((string) ($filtros['q'] ?? ''));
            $padraoEmail = '%'.$termoEmail.'%';
            $ehAdmin = $usuario->perfil === Perfil::Administrador;

            $emails = EmailSincronizado::query()
                ->when($pasta === 'lixeira', fn ($consulta) => $consulta->onlyTrashed(), fn ($consulta) => $consulta->where('direcao', $pasta === 'enviados' ? DirecaoEmail::Enviado : DirecaoEmail::Recebido))
                ->when($ehAdmin && filled($filtros['usuario'] ?? null), fn ($consulta) => $consulta->where('usuario_id', (int) $filtros['usuario']))
                ->when(filled($filtros['caixa'] ?? null), fn ($consulta) => $consulta->where('caixa_id', (int) $filtros['caixa']))
                ->when(filled($filtros['de'] ?? null), fn ($consulta) => $consulta->whereDate('data_email', '>=', $filtros['de']))
                ->when(filled($filtros['ate'] ?? null), fn ($consulta) => $consulta->whereDate('data_email', '<=', $filtros['ate']))
                ->when(mb_strlen($termoEmail) >= 2, fn ($consulta) => $consulta->where(fn ($q) => $q->where('assunto', 'like', $padraoEmail)->orWhere('corpo_texto', 'like', $padraoEmail)->orWhere('remetente', 'like', $padraoEmail)))
                ->when($usuario->perfil !== Perfil::Administrador, fn ($consulta) => $consulta->where('usuario_id', $usuario->id))
                ->with('processo:id,codigo_publico,numero_cnj');

            $emails = OrdenarLista::aplicar($emails, $request, [
                'data' => 'emails_sincronizados.data_email',
                'de' => $pasta === 'enviados' ? 'emails_sincronizados.destinatarios' : 'emails_sincronizados.remetente',
                'assunto' => 'emails_sincronizados.assunto',
                'processo' => 'emails_sincronizados.processo_id',
                'situacao' => 'emails_sincronizados.lido_em',
                'arquivado' => 'emails_sincronizados.deleted_at',
            ], 'data', 'desc');

            // Exportação só com cabeçalhos (data, remetente, destinatário, assunto): o corpo não sai do sistema. Fica na auditoria.
            if (($formato = Exportacao::formato($request)) !== null) {
                app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'mensagens_email', dadosDepois: ['pasta' => $pasta, 'filtros' => $filtros]);

                $linhas = $emails->get()->map(fn (EmailSincronizado $email): array => [
                    $email->data_email?->format('d/m/Y H:i'),
                    $email->remetente,
                    $email->destinatarios,
                    $email->assunto,
                    $email->processo?->numeroCnjFormatado(),
                ])->all();

                return Exportacao::responder($formato, 'emails-'.now()->format('Y-m-d-His'), 'E-mails', ['Data', 'De', 'Para', 'Assunto', 'Processo'], $linhas);
            }

            $emails = $emails->paginate(30)->withQueryString();

            return view('mensagens.email-lista', [
                'emails' => $emails,
                'aba' => $aba,
                'pasta' => $pasta,
                'admin' => $usuario->perfil === Perfil::Administrador,
                'aliases' => EnderecoEmail::query()->where('usuario_id', $usuario->id)->with('caixa:id,nome,ativo')->orderBy('endereco')->get(),
                'filtros' => $filtros,
                'caixas' => CaixaEmail::query()->orderBy('nome')->get(['id', 'nome', 'endereco']),
                'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
                'ehAdmin' => $ehAdmin,
            ]);
        }

        // Busca por assunto, texto ou remetente, na mensagem que abriu a conversa ou em qualquer resposta.
        $termo = trim((string) $request->query('q', ''));
        $padrao = '%'.$termo.'%';

        // Uma linha por conversa (a mensagem que abriu), com a última atividade.
        $conversas = MensagemInterna::query()
            ->whereNull('resposta_a_id')
            ->with(['remetente:id,name', 'destinatarios:id,name', 'processo:id,codigo_publico,numero_cnj'])
            ->withMax('respostas', 'created_at')
            ->when(mb_strlen($termo) >= 2, fn ($consulta) => $consulta->where(fn ($q) => $q
                ->where('assunto', 'like', $padrao)
                ->orWhere('corpo', 'like', $padrao)
                ->orWhereHas('remetente', fn ($r) => $r->where('name', 'like', $padrao))
                ->orWhereHas('respostas', fn ($r) => $r->where('corpo', 'like', $padrao)
                    ->orWhereHas('remetente', fn ($u) => $u->where('name', 'like', $padrao)))))
            ->when($aba === 'internas', fn ($consulta) => $consulta->where(fn ($q) => $q
                ->where('remetente_id', $usuario->id)
                ->orWhereHas('destinatarios', fn ($d) => $d->whereKey($usuario->id))
                ->orWhereHas('respostas', fn ($r) => $r->where('remetente_id', $usuario->id))
                ->orWhereHas('respostas.destinatarios', fn ($d) => $d->whereKey($usuario->id))))
            // Pela última atividade: a conversa sobe quando chega uma resposta.
            ->orderByRaw('coalesce(respostas_max_created_at, created_at) desc')
            ->orderByDesc('id');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $conversas->get()->map(fn (MensagemInterna $mensagem): array => [
                $mensagem->created_at?->format('d/m/Y H:i'),
                $mensagem->assunto,
                $mensagem->remetente?->name,
                $mensagem->destinatarios->pluck('name')->implode(', '),
                $mensagem->processo?->numeroCnjFormatado(),
            ])->all();

            return Exportacao::responder($formato, 'mensagens-internas-'.now()->format('Y-m-d-His'), 'Mensagens internas', ['Data', 'Assunto', 'Remetente', 'Destinatários', 'Processo'], $linhas);
        }

        // Aba de mensagens internas: uma linha por pessoa (1 a 1) e uma por grupo (mais de duas pessoas).
        $secoes = $aba === 'internas' ? $this->secoesDasConversas(clone $conversas, $usuario) : null;

        $conversas = $conversas->paginate(30)->withQueryString();

        $naoLidas = MensagemInterna::query()
            ->whereHas('destinatarios', fn ($d) => $d->whereKey($usuario->id)->whereNull('mensagem_destinatario.lida_em'))
            ->get(['id', 'resposta_a_id'])
            ->map(fn (MensagemInterna $mensagem): int => $mensagem->resposta_a_id ?? $mensagem->id)
            ->flip();

        return view('mensagens.index', ['conversas' => $conversas, 'secoes' => $secoes, 'aba' => $aba, 'naoLidas' => $naoLidas, 'admin' => $usuario->perfil === Perfil::Administrador]);
    }

    /**
     * Linha do tempo com uma pessoa: todas as conversas 1 a 1 entre o usuário e ela, em ordem cronológica.
     * Responder usa a conversa mais recente entre os dois.
     */
    public function pessoa(Request $request, User $pessoa): View
    {
        $eu = $request->user();
        abort_if($pessoa->id === $eu->id, 404);

        $raizes = MensagemInterna::query()
            ->whereNull('resposta_a_id')
            ->has('destinatarios', '=', 1)
            ->where(fn ($consulta) => $consulta
                ->where(fn ($a) => $a->where('remetente_id', $eu->id)->whereHas('destinatarios', fn ($d) => $d->whereKey($pessoa->id)))
                ->orWhere(fn ($b) => $b->where('remetente_id', $pessoa->id)->whereHas('destinatarios', fn ($d) => $d->whereKey($eu->id))))
            ->orderByDesc('id')
            ->pluck('id');

        abort_if($raizes->isEmpty(), 404);

        $mensagens = MensagemInterna::query()
            ->with(['remetente:id,name', 'destinatarios:id,name', 'anexos'])
            ->whereIn('id', $raizes)
            ->orWhereIn('resposta_a_id', $raizes)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($mensagens as $item) {
            $item->destinatarios()->wherePivotNull('lida_em')->updateExistingPivot($eu->id, ['lida_em' => now()]);
        }

        return view('mensagens.show', [
            'raiz' => MensagemInterna::query()->findOrFail($raizes->first()),
            'mensagens' => $mensagens,
            'sugestao' => null,
            'participa' => true,
            'incluiveis' => collect(),
            'pessoa' => $pessoa,
        ]);
    }

    /**
     * Conversas agrupadas por participante: pessoas (conversa 1 a 1) e grupos (mais de duas pessoas).
     * Cada linha leva à conversa mais recente daquele grupo de participantes.
     *
     * @return array{pessoas: list<array{conversa: MensagemInterna, nomes: string, nao_lida: bool}>, grupos: list<array{conversa: MensagemInterna, nomes: string, nao_lida: bool}>}
     */
    private function secoesDasConversas(Builder $consulta, User $usuario): array
    {
        $conversas = $consulta
            ->with(['remetente:id,name,codigo_publico,foto_caminho', 'destinatarios:id,name,codigo_publico,foto_caminho'])
            ->limit(300)
            ->get();

        // Última mensagem de cada conversa (a resposta mais recente ou, sem respostas, a mensagem que abriu), numa consulta só.
        $ultimas = MensagemInterna::query()
            ->whereIn('resposta_a_id', $conversas->pluck('id'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'resposta_a_id', 'corpo', 'created_at'])
            ->unique('resposta_a_id')
            ->keyBy('resposta_a_id');

        $linhas = $conversas
            ->map(function (MensagemInterna $conversa) use ($usuario, $ultimas): array {
                $outros = $conversa->destinatarios->push($conversa->remetente)
                    ->filter()
                    ->unique('id')
                    ->reject(fn (User $pessoa): bool => $pessoa->id === $usuario->id)
                    ->values();

                return [
                    'conversa' => $conversa,
                    'ultima' => $ultimas->get($conversa->id) ?? $conversa,
                    'chave' => $outros->pluck('id')->sort()->implode(','),
                    'nomes' => $outros->pluck('name')->implode(', '),
                    'outro' => $outros->count() === 1 ? $outros->first() : null,
                    'tamanho' => $outros->count(),
                ];
            });

        // Conversas com alguma mensagem não lida para o usuário (mesmo critério da lista).
        $naoLidas = MensagemInterna::query()
            ->whereHas('destinatarios', fn ($d) => $d->whereKey($usuario->id)->whereNull('mensagem_destinatario.lida_em'))
            ->get(['id', 'resposta_a_id'])
            ->map(fn (MensagemInterna $mensagem): int => $mensagem->resposta_a_id ?? $mensagem->id)
            ->flip();

        // Um item por participante: a conversa mais recente abre, e a linha fica "nova" se qualquer conversa do grupo tiver não lida.
        $porChave = $linhas->groupBy('chave')->map(function ($grupo) use ($naoLidas): array {
            $recente = $grupo->first();
            $outro = $recente['outro'];

            return [
                'conversa' => $recente['conversa'],
                'ultima' => $recente['ultima'],
                'outro' => $outro,
                'nomes' => $recente['nomes'],
                'nao_lida' => $grupo->contains(fn (array $linha): bool => $naoLidas->has($linha['conversa']->id)),
                'url' => $outro !== null
                    ? route('mensagens.pessoa', $outro)
                    : route('mensagens.show', $recente['conversa']),
                'tamanho' => $recente['tamanho'],
            ];
        })->values();

        return [
            'pessoas' => $porChave->where('tamanho', 1)->values()->all(),
            'grupos' => $porChave->where('tamanho', '>', 1)->values()->all(),
        ];
    }

    /**
     * E-mail recebido: marca como lido, registra na auditoria quando o administrador abre o e-mail de outro (D26).
     */
    public function verEmail(Request $request, EmailSincronizado $email, Auditoria $auditoria): View
    {
        $usuario = $request->user();
        abort_unless($email->visivelPara($usuario), 404);

        if (! $email->eDoUsuario($usuario)) {
            $auditoria->registrar(
                acao: AcaoAuditoria::VisualizarEmailAlheio,
                entidade: 'emails_sincronizados',
                entidadeId: $email->id,
                entidadeCodigoPublico: $email->codigo_publico,
            );
        } elseif ($email->lido_em === null) {
            $email->update(['lido_em' => now()]);
        }

        return view('mensagens.email', [
            'email' => $email->load('processo:id,codigo_publico,numero_cnj', 'processoSugerido:id,codigo_publico,numero_cnj'),
            'processos' => Processo::query()->visiveisPara($usuario)->latest('id')->limit(300)->get(['id', 'codigo_publico', 'numero_cnj', 'objeto']),
        ]);
    }

    /**
     * Tela de escrever e-mail: só os aliases do próprio usuário (D28).
     */
    public function novoEmail(Request $request): View
    {
        return view('mensagens.email-novo', [
            'aliases' => EnderecoEmail::query()->where('usuario_id', $request->user()->id)->with('caixa:id,nome,ativo')->orderBy('endereco')->get(),
            'processos' => Processo::query()->visiveisPara($request->user())->latest('id')->limit(300)->get(['id', 'codigo_publico', 'numero_cnj', 'objeto']),
            'sugestoes' => User::query()->where('ativo', true)->pluck('email')->merge(ContatoEmail::query()->pluck('email'))->filter()->unique()->sort()->values(),
        ]);
    }

    /**
     * Envia pelo alias escolhido e grava a cópia em Enviados. Erros de envio voltam para a tela com a mensagem.
     */
    /**
     * Arquivos enviados do computador, como anexos do e-mail.
     *
     * @return list<array{nome: string, conteudo: string}>
     */
    private function anexosDoComputador(Request $request): array
    {
        return collect($request->file('anexos_arquivos', []))
            ->map(fn ($arquivo): array => ['nome' => $arquivo->getClientOriginalName(), 'conteudo' => (string) file_get_contents($arquivo->getRealPath())])
            ->values()
            ->all();
    }

    public function enviarEmail(Request $request, EnvioEmail $envio, OneDrive $onedrive, AcessoArquivos $acesso): RedirectResponse
    {
        $dados = $request->validate([
            'alias_id' => ['required', 'integer', 'exists:enderecos_email,id'],
            'para' => ['required', 'string', 'max:1000'],
            'copia' => ['nullable', 'string', 'max:1000'],
            'copia_oculta' => ['nullable', 'string', 'max:1000'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:20000'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'responde_a' => ['nullable', 'string', 'max:64'],
            'citados' => ['nullable', 'array', 'max:20'],
            'citados.*' => ['integer', 'exists:users,id'],
            'anexos_onedrive' => ['nullable', 'array', 'max:10'],
            'anexos_onedrive.*' => ['string', 'max:200'],
            'anexos_arquivos' => ['nullable', 'array', 'max:5'],
            'anexos_arquivos.*' => ['file', 'max:10240'],
        ]);

        $alias = EnderecoEmail::query()->where('usuario_id', $request->user()->id)->findOrFail($dados['alias_id']);

        // Resposta: só a e-mails recebidos pelo próprio usuário, para manter a conversa (In-Reply-To e References).
        $respostaA = null;

        if (filled($dados['responde_a'] ?? null)) {
            $respostaA = EmailSincronizado::query()
                ->where('codigo_publico', $dados['responde_a'])
                ->where('usuario_id', $request->user()->id)
                ->where('direcao', DirecaoEmail::Recebido)
                ->firstOrFail();
        }
        $destinatarios = $this->listaDeEnderecos($dados['para']);
        $copias = $this->listaDeEnderecos((string) ($dados['copia'] ?? ''));
        $copiasOcultas = $this->listaDeEnderecos((string) ($dados['copia_oculta'] ?? ''));

        if ($destinatarios === []) {
            return back()->withErrors(['para' => 'Informe pelo menos um destinatário com e-mail válido.'])->withInput();
        }

        $processo = filled($dados['processo_id'] ?? null) ? Processo::query()->findOrFail($dados['processo_id']) : null;

        try {
            $email = $envio->enviar($request->user(), $alias, $destinatarios, $copias, $dados['assunto'], $dados['corpo'], $processo, $respostaA, array_merge($this->anexosDoOneDrive($request->user(), $dados['anexos_onedrive'] ?? [], $onedrive, $acesso), $this->anexosDoComputador($request)), $copiasOcultas);
        } catch (RuntimeException $erro) {
            return back()->withErrors(['envio' => $erro->getMessage()])->withInput();
        }

        return redirect()->route('mensagens.email.show', $email)->with('status', 'E-mail enviado.');
    }

    /**
     * Exclusão lógica (Lixeira) com motivo, como nas demais exclusões do sistema.
     */
    public function excluirEmail(Request $request, EmailSincronizado $email): RedirectResponse
    {
        abort_unless($email->eDoUsuario($request->user()) || $request->user()->perfil === Perfil::Administrador, 404);

        $motivo = $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Informe o motivo da exclusão.'])['motivo'];
        $email->excluir($motivo);

        return redirect()->route('mensagens.index', ['aba' => 'email', 'pasta' => 'lixeira'])->with('status', 'E-mail movido para a Lixeira.');
    }

    /**
     * Restaura da Lixeira. Só o administrador restaura (regra de exclusão do sistema).
     */
    public function restaurarEmail(Request $request, EmailSincronizado $email): RedirectResponse
    {
        abort_unless($request->user()->perfil === Perfil::Administrador, 403);

        $email->restore();

        return redirect()->route('mensagens.email.show', $email)->with('status', 'E-mail restaurado.');
    }

    /**
     * Envia um arquivo do computador para a pasta do OneDrive escolhida (só pastas que o usuário pode abrir).
     * O arquivo enviado é depois anexado à mensagem pelo id devolvido.
     */
    public function enviarParaOneDrive(Request $request, OneDrive $onedrive, AcessoArquivos $acesso): JsonResponse
    {
        $dados = $request->validate([
            'pasta' => ['required', 'string', 'max:200'],
            'arquivo' => ['required', 'file', 'max:4096'],
        ]);

        $usuario = $request->user();

        if ($acesso->caminho($usuario, $dados['pasta']) === null) {
            return response()->json(['erro' => 'Você não pode enviar arquivos para esta pasta.'], 403);
        }

        $nome = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|', '#', '%', '&', '{', '}', '~'], '_', trim($dados['arquivo']->getClientOriginalName())) ?: 'arquivo';
        $item = $onedrive->enviarArquivo($dados['pasta'], mb_substr($nome, 0, 180), File::get($dados['arquivo']->getRealPath()));

        return response()->json(['id' => $item['id'], 'nome' => $item['name'] ?? $nome]);
    }

    /**
     * Pessoas para citar numa mensagem: usuários ativos cujo nome começa com o texto digitado.
     */
    public function buscarUsuarios(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q', ''));

        $usuarios = User::query()
            ->where('ativo', true)
            ->when($termo !== '', fn ($consulta) => $consulta->where('name', 'like', $termo.'%'))
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name']);

        return response()->json(['usuarios' => $usuarios]);
    }

    /**
     * Avisa cada pessoa citada numa mensagem (exceto quem escreveu).
     *
     * @param  list<int|string>  $citados
     */
    private function avisarCitados(MensagemInterna $mensagem, array $citados, User $autor, string $url): void
    {
        $ids = collect($citados)->map(fn ($id): int => (int) $id)->reject(fn (int $id): bool => $id === $autor->id)->unique();

        foreach (User::query()->whereIn('id', $ids)->get() as $usuario) {
            Avisos::paraUsuario($usuario, 'mensagem_citada', $autor->name.' citou você', Str::limit((string) $mensagem->corpo, 120), ['url' => $url, 'mensagem_id' => $mensagem->id]);
        }
    }

    /**
     * Navega pelas pastas do OneDrive para anexar: lista o conteúdo de uma pasta (ou a entrada do usuário).
     * Só mostra pastas que o usuário pode ver; administrador vê tudo.
     */
    public function pastasOneDrive(Request $request, OneDrive $onedrive, AcessoArquivos $acesso): JsonResponse
    {
        $usuario = $request->user();
        $raiz = $acesso->raiz();

        if ($raiz === null) {
            return response()->json(['erro' => 'OneDrive não conectado.', 'itens' => [], 'caminho' => []]);
        }

        $pastaId = (string) $request->query('pasta', '');

        if ($pastaId === '') {
            if ($acesso->veTudo($usuario)) {
                $pastaId = $raiz;
            } else {
                $itens = collect(array_keys($acesso->pastasDoUsuario($usuario)))
                    ->map(fn (string $id): array => ['id' => $id, 'nome' => (string) ($onedrive->dados($id)['name'] ?? 'Pasta'), 'pasta' => true, 'tamanho' => 0])
                    ->values()->all();

                return response()->json(['itens' => $itens, 'caminho' => []]);
            }
        }

        $caminho = $acesso->caminho($usuario, $pastaId);

        if ($caminho === null) {
            return response()->json(['erro' => 'Você não pode abrir esta pasta.', 'itens' => [], 'caminho' => []], 403);
        }

        $ocultas = $acesso->ocultas($usuario);

        $itens = collect($onedrive->filhos($pastaId))
            ->reject(fn (array $item): bool => in_array($item['id'], $ocultas, true))
            ->map(fn (array $item): array => [
                'id' => $item['id'],
                'nome' => $item['name'],
                'pasta' => isset($item['folder']),
                'tamanho' => $item['size'] ?? 0,
            ])
            ->sortBy(fn (array $item): string => ($item['pasta'] ? '0' : '1').mb_strtolower($item['nome']))
            ->values()
            ->all();

        return response()->json(['itens' => $itens, 'caminho' => $caminho]);
    }

    /**
     * Busca arquivos no OneDrive para anexar ao e-mail. Só as pastas que o usuário pode ver (administrador vê tudo).
     */
    public function anexosOneDrive(Request $request, OneDrive $onedrive, AcessoArquivos $acesso): JsonResponse
    {
        $termo = trim((string) $request->query('q', ''));

        if (mb_strlen($termo) < 2) {
            return response()->json(['arquivos' => []]);
        }

        $usuario = $request->user();
        $raiz = $acesso->raiz();

        if ($raiz === null) {
            return response()->json(['arquivos' => [], 'erro' => 'OneDrive não conectado.']);
        }

        $pastas = $acesso->veTudo($usuario) ? [$raiz] : array_keys($acesso->pastasDoUsuario($usuario));
        $arquivos = [];

        foreach ($pastas as $pasta) {
            foreach ($onedrive->buscar($pasta, $termo) as $item) {
                if (! isset($item['file'])) {
                    continue;
                }

                $arquivos[] = ['id' => $item['id'], 'nome' => $item['name'], 'tamanho' => $item['size'] ?? 0];

                if (count($arquivos) >= 30) {
                    break 2;
                }
            }
        }

        return response()->json(['arquivos' => $arquivos]);
    }

    /**
     * Baixa do OneDrive os arquivos escolhidos para o anexo, respeitando as pastas que o usuário pode ver.
     *
     * @param  list<string>  $ids
     * @return list<array{nome: string, conteudo: string}>
     */
    private function anexosDoOneDrive(User $usuario, array $ids, OneDrive $onedrive, AcessoArquivos $acesso): array
    {
        $limiteArquivo = 10 * 1024 * 1024;
        $limiteTotal = 20 * 1024 * 1024;
        $total = 0;
        $anexos = [];

        foreach (array_unique($ids) as $id) {
            $dados = $onedrive->dados($id);

            if (isset($dados['folder'])) {
                throw new RuntimeException('"'.$dados['name'].'" é uma pasta, não um arquivo.');
            }

            $pastaPai = $dados['parentReference']['id'] ?? null;

            if (! $acesso->veTudo($usuario) && ($pastaPai === null || $acesso->caminho($usuario, $pastaPai) === null)) {
                throw new RuntimeException('Você não tem acesso ao arquivo "'.$dados['name'].'".');
            }

            $tamanho = (int) ($dados['size'] ?? 0);

            if ($tamanho > $limiteArquivo || $total + $tamanho > $limiteTotal) {
                throw new RuntimeException('Anexos grandes demais: até 10 MB por arquivo e 20 MB no total.');
            }

            $total += $tamanho;
            $anexos[] = ['nome' => (string) $dados['name'], 'conteudo' => $onedrive->baixar($id)];
        }

        return $anexos;
    }

    /**
     * Envia um arquivo do computador para a pasta Documentos do cliente principal do processo escolhido.
     */
    public function uploadDocumento(Request $request, OneDrive $onedrive, AcessoArquivos $acesso, PastasOneDrive $pastas): RedirectResponse
    {
        $dados = $request->validate([
            'processo_id' => ['required', 'integer', 'exists:processos,id'],
            'arquivo' => ['required', 'file', 'max:4096'],
        ]);

        $usuario = $request->user();
        $processo = Processo::query()->findOrFail($dados['processo_id']);
        abort_unless($processo->visivelPara($usuario), 404);

        $contato = $processo->contatos()->orderByPivot('principal', 'desc')->first();

        if ($contato === null) {
            return back()->withErrors(['arquivo' => 'O processo não tem cliente para receber o arquivo.']);
        }

        $pasta = $pastas->pastaDe($contato, PastaOneDrive::DOCUMENTOS);

        if ($pasta === null) {
            return back()->withErrors(['arquivo' => 'A pasta Documentos deste cliente ainda não existe no OneDrive.']);
        }

        if (! $acesso->veTudo($usuario) && $acesso->caminho($usuario, $pasta->item_id) === null) {
            return back()->withErrors(['arquivo' => 'Você não tem acesso à pasta Documentos deste cliente.']);
        }

        $arquivo = $request->file('arquivo');

        try {
            $onedrive->enviarArquivo($pasta->item_id, $arquivo->getClientOriginalName(), (string) file_get_contents($arquivo->getRealPath()));
        } catch (\Throwable $erro) {
            return back()->withErrors(['arquivo' => 'Não consegui enviar: '.mb_substr($erro->getMessage(), 0, 160)]);
        }

        return back()->with('status', 'Arquivo enviado para Documentos de '.$contato->nome.'.');
    }

    /**
     * Confere os arquivos do OneDrive escolhidos para uma mensagem interna: só pastas que o usuário pode ver.
     *
     * @param  list<string>  $ids
     * @return list<array{id: string, nome: string, tamanho: int}>
     */
    private function anexosInternos(User $usuario, array $ids, OneDrive $onedrive, AcessoArquivos $acesso): array
    {
        $limiteArquivo = 10 * 1024 * 1024;
        $limiteTotal = 20 * 1024 * 1024;
        $total = 0;
        $lista = [];

        foreach (array_unique($ids) as $id) {
            $dados = $onedrive->dados($id);

            if (isset($dados['folder'])) {
                throw new RuntimeException('"'.$dados['name'].'" é uma pasta, não um arquivo.');
            }

            $pastaPai = $dados['parentReference']['id'] ?? null;

            if (! $acesso->veTudo($usuario) && ($pastaPai === null || $acesso->caminho($usuario, $pastaPai) === null)) {
                throw new RuntimeException('Você não tem acesso ao arquivo "'.$dados['name'].'".');
            }

            $tamanho = (int) ($dados['size'] ?? 0);

            if ($tamanho > $limiteArquivo || $total + $tamanho > $limiteTotal) {
                throw new RuntimeException('Anexos grandes demais: até 10 MB por arquivo e 20 MB no total.');
            }

            $total += $tamanho;
            $lista[] = ['id' => $id, 'nome' => (string) $dados['name'], 'tamanho' => $tamanho];
        }

        return $lista;
    }

    /**
     * Baixa um anexo de mensagem interna. Quem vê a mensagem baixa, desde que possa ver a pasta do arquivo.
     */
    public function baixarAnexoInterno(Request $request, MensagemAnexo $anexo, OneDrive $onedrive, AcessoArquivos $acesso): StreamedResponse
    {
        $usuario = $request->user();
        abort_unless($anexo->mensagem !== null && $anexo->mensagem->visivelPara($usuario), 404);

        $dados = $onedrive->dados($anexo->onedrive_item_id);
        $pastaPai = $dados['parentReference']['id'] ?? null;

        if (! $acesso->veTudo($usuario) && ($pastaPai === null || $acesso->caminho($usuario, $pastaPai) === null)) {
            abort(403, 'Você não tem acesso à pasta deste arquivo.');
        }

        $conteudo = $onedrive->baixar($anexo->onedrive_item_id);

        return response()->streamDownload(function () use ($conteudo): void {
            echo $conteudo;
        }, $anexo->nome);
    }

    /**
     * Grava os anexos confirmados na mensagem (ou resposta).
     *
     * @param  list<array{id: string, nome: string, tamanho: int}>  $anexos
     */
    private function gravarAnexosInternos(MensagemInterna $mensagem, array $anexos, User $autor): void
    {
        foreach ($anexos as $anexo) {
            MensagemAnexo::query()->create([
                'mensagem_interna_id' => $mensagem->id,
                'onedrive_item_id' => $anexo['id'],
                'nome' => $anexo['nome'],
                'tamanho' => $anexo['tamanho'],
                'criado_por' => $autor->id,
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private function listaDeEnderecos(string $texto): array
    {
        return collect(preg_split('/[\s,;]+/', $texto) ?: [])
            ->map(fn (string $e): string => mb_strtolower(trim($e)))
            ->filter(fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Vínculo confirmado pelo usuário (a sugestão de CNJ só vira vínculo quando alguém confirma aqui; D27).
     */
    public function vincularEmail(Request $request, EmailSincronizado $email, Emails $emails): RedirectResponse
    {
        $dados = $request->validate(['processo_id' => ['required', 'integer', 'exists:processos,id']]);
        $processo = Processo::query()->findOrFail($dados['processo_id']);

        $emails->vincularProcesso($email, $processo, $request->user());

        return redirect()->route('mensagens.email.show', $email)->with('status', 'E-mail vinculado ao processo.');
    }

    public function create(): View
    {
        return view('mensagens.form', ['usuarios' => User::query()->where('ativo', true)->whereKeyNot(auth()->id())->orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $request, OneDrive $onedrive, AcessoArquivos $acesso): RedirectResponse
    {
        $dados = $request->validate([
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', 'exists:users,id'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:20000'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'citados' => ['nullable', 'array', 'max:20'],
            'citados.*' => ['integer', 'exists:users,id'],
            'anexos_onedrive' => ['nullable', 'array', 'max:10'],
            'anexos_onedrive.*' => ['string', 'max:200'],
            'anexos_arquivos' => ['nullable', 'array', 'max:5'],
            'anexos_arquivos.*' => ['file', 'max:10240'],
        ]);

        try {
            $anexos = $this->anexosInternos($request->user(), $dados['anexos_onedrive'] ?? [], $onedrive, $acesso);
        } catch (RuntimeException $erro) {
            return back()->withErrors(['anexos' => $erro->getMessage()])->withInput();
        }

        $mensagem = MensagemInterna::create([
            'remetente_id' => $request->user()->id,
            'assunto' => $dados['assunto'],
            'corpo' => $dados['corpo'],
            'processo_id' => $dados['processo_id'] ?? null,
        ]);
        $this->entregar($mensagem, $dados['destinatarios'], $request->user());
        $this->avisarCitados($mensagem, $dados['citados'] ?? [], $request->user(), route('mensagens.show', $mensagem));
        $this->gravarAnexosInternos($mensagem, $anexos, $request->user());

        return redirect()->route('mensagens.show', $mensagem)->with('status', 'Mensagem enviada.');
    }

    public function show(Request $request, MensagemInterna $mensagem, Auditoria $auditoria): View
    {
        $usuario = $request->user();
        $raiz = $mensagem->resposta_a_id ? MensagemInterna::query()->findOrFail($mensagem->resposta_a_id) : $mensagem;
        $mensagens = MensagemInterna::query()->with(['remetente:id,name', 'destinatarios:id,name'])->whereKey($raiz->id)->orWhere('resposta_a_id', $raiz->id)->orderBy('id')->get();
        $participa = $mensagens->contains(fn (MensagemInterna $item): bool => $item->remetente_id === $usuario->id || $item->destinatarios->contains($usuario->id));

        abort_unless($participa || $usuario->perfil === Perfil::Administrador, 403);

        if (! $participa) {
            // Administrador lendo conversa de outros: fica na auditoria (D26).
            $auditoria->registrar(acao: AcaoAuditoria::VisualizarEmailAlheio, entidade: 'mensagem_interna', entidadeId: $raiz->id, dadosDepois: ['assunto' => $raiz->assunto]);
        }

        foreach ($mensagens as $item) {
            $item->destinatarios()->wherePivotNull('lida_em')->updateExistingPivot($usuario->id, ['lida_em' => now()]);
        }

        // Sugestão de processo pelo número CNJ no texto: só com confirmação (D27).
        $sugestao = null;

        if ($raiz->processo_id === null && preg_match('/\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}/', $mensagens->pluck('corpo')->implode("\n"), $achado) === 1) {
            $sugestao = Processo::query()->where('numero_cnj', NumeroCnj::normalizar($achado[0]))->first();
            $sugestao = $sugestao?->visivelPara($usuario) ? $sugestao : null;
        }

        $incluiveis = $participa
            ? User::query()->where('ativo', true)->whereNotIn('id', $this->participantesDaConversa($mensagens))->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('mensagens.show', ['raiz' => $raiz->load('processo'), 'mensagens' => $mensagens, 'sugestao' => $sugestao, 'participa' => $participa, 'incluiveis' => $incluiveis]);
    }

    /**
     * Inclui pessoas numa conversa já iniciada. Quem já participa pode incluir; as pessoas incluídas passam a ver a conversa inteira.
     */
    public function incluir(Request $request, MensagemInterna $mensagem): RedirectResponse
    {
        $dados = $request->validate([
            'usuarios' => ['required', 'array', 'min:1', 'max:20'],
            'usuarios.*' => ['integer', 'exists:users,id'],
        ], ['usuarios.required' => 'Escolha quem incluir.']);

        $usuario = $request->user();
        $raiz = $mensagem->resposta_a_id ? MensagemInterna::query()->findOrFail($mensagem->resposta_a_id) : $mensagem;
        $conversa = MensagemInterna::query()->with('destinatarios:id')->whereKey($raiz->id)->orWhere('resposta_a_id', $raiz->id)->get();
        $participantes = $this->participantesDaConversa($conversa);

        abort_unless($participantes->contains($usuario->id), 403);

        $novos = collect($dados['usuarios'])->map(fn ($id): int => (int) $id)->unique()->reject(fn (int $id): bool => $participantes->contains($id))->values();

        if ($novos->isEmpty()) {
            return back()->with('status', 'Essas pessoas já participam da conversa.');
        }

        $raiz->destinatarios()->syncWithoutDetaching($novos->all());

        foreach (User::query()->whereIn('id', $novos)->get() as $incluido) {
            MensagemInternaRecebida::dispatch($raiz, $incluido->id);
            Avisos::paraUsuario($incluido, 'mensagem_interna', 'Você foi incluído em uma conversa', 'De: '.$usuario->name.' · '.Str::limit((string) ($raiz->assunto ?? $raiz->corpo), 100), ['mensagem_id' => $raiz->id]);
        }

        return redirect()->route('mensagens.show', $raiz)->with('status', 'Pessoas incluídas na conversa.');
    }

    /**
     * @param  Collection<int, MensagemInterna>  $conversa
     * @return Collection<int, int>
     */
    private function participantesDaConversa(iterable $conversa): \Illuminate\Support\Collection
    {
        return $conversa->flatMap(fn (MensagemInterna $item) => [$item->remetente_id, ...$item->destinatarios->pluck('id')])->unique()->values();
    }

    public function responder(Request $request, MensagemInterna $mensagem, OneDrive $onedrive, AcessoArquivos $acesso): RedirectResponse
    {
        $dados = $request->validate(['corpo' => ['required', 'string', 'max:20000'], 'citados' => ['nullable', 'array', 'max:20'], 'citados.*' => ['integer', 'exists:users,id'], 'anexos_onedrive' => ['nullable', 'array', 'max:10'], 'anexos_onedrive.*' => ['string', 'max:200']]);
        $usuario = $request->user();
        $raiz = $mensagem->resposta_a_id ? MensagemInterna::query()->findOrFail($mensagem->resposta_a_id) : $mensagem;
        $conversa = MensagemInterna::query()->with('destinatarios:id')->whereKey($raiz->id)->orWhere('resposta_a_id', $raiz->id)->get();

        // Responde a todos que participam da conversa.
        $participantes = $conversa->flatMap(fn (MensagemInterna $item) => [$item->remetente_id, ...$item->destinatarios->pluck('id')])->unique();
        abort_unless($participantes->contains($usuario->id), 403);

        try {
            $anexos = $this->anexosInternos($usuario, $dados['anexos_onedrive'] ?? [], $onedrive, $acesso);
        } catch (RuntimeException $erro) {
            return back()->withErrors(['anexos' => $erro->getMessage()]);
        }

        $resposta = MensagemInterna::create(['remetente_id' => $usuario->id, 'assunto' => $raiz->assunto, 'corpo' => $dados['corpo'], 'resposta_a_id' => $raiz->id, 'processo_id' => $raiz->processo_id]);
        $this->entregar($resposta, $participantes->reject(fn (int $id): bool => $id === $usuario->id)->values()->all(), $usuario);
        $this->avisarCitados($resposta, $dados['citados'] ?? [], $usuario, route('mensagens.show', $raiz));
        $this->gravarAnexosInternos($resposta, $anexos, $usuario);

        return redirect()->route('mensagens.show', $raiz)->with('status', 'Resposta enviada.');
    }

    /**
     * Vincular a conversa a um processo (inclusive a sugestão, depois de confirmada).
     */
    public function vincular(Request $request, MensagemInterna $mensagem): RedirectResponse
    {
        $dados = $request->validate(['processo_id' => ['required', 'integer', 'exists:processos,id']]);
        $processo = Processo::query()->findOrFail($dados['processo_id']);
        abort_unless($processo->visivelPara($request->user()) && $mensagem->visivelPara($request->user()), 403);

        MensagemInterna::query()->whereKey($mensagem->id)->orWhere('resposta_a_id', $mensagem->id)->update(['processo_id' => $processo->id]);

        return back()->with('status', 'Conversa vinculada ao processo.');
    }

    /**
     * @param  list<int>  $destinatarios
     */
    private function entregar(MensagemInterna $mensagem, array $destinatarios, User $remetente): void
    {
        $mensagem->destinatarios()->sync($destinatarios);

        foreach (User::query()->whereIn('id', $destinatarios)->get() as $usuario) {
            MensagemInternaRecebida::dispatch($mensagem, $usuario->id);
            Avisos::paraUsuario($usuario, 'mensagem_interna', 'Mensagem de '.$remetente->name, Str::limit($mensagem->assunto ?? $mensagem->corpo, 120), ['mensagem_id' => $mensagem->id]);
        }
    }
}
