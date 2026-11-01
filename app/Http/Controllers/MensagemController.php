<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Enums\DirecaoEmail;
use App\Enums\Perfil;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Models\MensagemInterna;
use App\Models\Processo;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\Email\EnvioEmail;
use App\Services\Emails;
use App\Support\Avisos;
use App\Support\NumeroCnj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

/**
 * Mensagens › Internas (G2; D26 a D28). Cada conversa começa numa mensagem e
 * segue pelas respostas. Quem participa vê; o administrador vê qualquer
 * conversa, com registro na auditoria. A sugestão de processo pelo número CNJ
 * só vale depois de confirmada. Webmail entra na Fase 4.
 */
class MensagemController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $aba = in_array($request->query('aba'), ['recebidas', 'enviadas', 'todas', 'email'], true) ? $request->query('aba') : 'recebidas';

        if ($aba === 'todas' && $usuario->perfil !== Perfil::Administrador) {
            $aba = 'recebidas';
        }

        // E-mail: cada um vê os próprios aliases; o administrador vê todos (D26, D28).
        if ($aba === 'email') {
            $pasta = in_array($request->query('pasta'), ['recebidos', 'enviados', 'lixeira'], true) ? $request->query('pasta') : 'recebidos';

            $emails = EmailSincronizado::query()
                ->when($pasta === 'lixeira', fn ($consulta) => $consulta->onlyTrashed(), fn ($consulta) => $consulta->where('direcao', $pasta === 'enviados' ? DirecaoEmail::Enviado : DirecaoEmail::Recebido))
                ->when($usuario->perfil !== Perfil::Administrador, fn ($consulta) => $consulta->where('usuario_id', $usuario->id))
                ->with('processo:id,codigo_publico,numero_cnj')
                ->orderByDesc('data_email')
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString();

            return view('mensagens.email-lista', [
                'emails' => $emails,
                'aba' => $aba,
                'pasta' => $pasta,
                'admin' => $usuario->perfil === Perfil::Administrador,
                'aliases' => EnderecoEmail::query()->where('usuario_id', $usuario->id)->with('caixa:id,nome,ativo')->orderBy('endereco')->get(),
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
            ->when($aba === 'recebidas', fn ($consulta) => $consulta->where(fn ($q) => $q
                ->whereHas('destinatarios', fn ($d) => $d->whereKey($usuario->id))
                ->orWhereHas('respostas.destinatarios', fn ($d) => $d->whereKey($usuario->id))))
            ->when($aba === 'enviadas', fn ($consulta) => $consulta->where(fn ($q) => $q
                ->where('remetente_id', $usuario->id)
                ->orWhereHas('respostas', fn ($r) => $r->where('remetente_id', $usuario->id))))
            // Pela última atividade: a conversa sobe quando chega uma resposta.
            ->orderByRaw('coalesce(respostas_max_created_at, created_at) desc')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $naoLidas = MensagemInterna::query()
            ->whereHas('destinatarios', fn ($d) => $d->whereKey($usuario->id)->whereNull('mensagem_destinatario.lida_em'))
            ->get(['id', 'resposta_a_id'])
            ->map(fn (MensagemInterna $mensagem): int => $mensagem->resposta_a_id ?? $mensagem->id)
            ->flip();

        return view('mensagens.index', ['conversas' => $conversas, 'aba' => $aba, 'naoLidas' => $naoLidas, 'admin' => $usuario->perfil === Perfil::Administrador]);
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
        ]);
    }

    /**
     * Envia pelo alias escolhido e grava a cópia em Enviados. Erros de envio voltam para a tela com a mensagem.
     */
    public function enviarEmail(Request $request, EnvioEmail $envio): RedirectResponse
    {
        $dados = $request->validate([
            'alias_id' => ['required', 'integer', 'exists:enderecos_email,id'],
            'para' => ['required', 'string', 'max:1000'],
            'copia' => ['nullable', 'string', 'max:1000'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:20000'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'responde_a' => ['nullable', 'string', 'max:64'],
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

        if ($destinatarios === []) {
            return back()->withErrors(['para' => 'Informe pelo menos um destinatário com e-mail válido.'])->withInput();
        }

        $processo = filled($dados['processo_id'] ?? null) ? Processo::query()->findOrFail($dados['processo_id']) : null;

        try {
            $email = $envio->enviar($request->user(), $alias, $destinatarios, $copias, $dados['assunto'], $dados['corpo'], $processo, $respostaA);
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

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', 'exists:users,id'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:20000'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
        ]);

        $mensagem = MensagemInterna::create([
            'remetente_id' => $request->user()->id,
            'assunto' => $dados['assunto'],
            'corpo' => $dados['corpo'],
            'processo_id' => $dados['processo_id'] ?? null,
        ]);
        $this->entregar($mensagem, $dados['destinatarios'], $request->user());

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

        return view('mensagens.show', ['raiz' => $raiz->load('processo'), 'mensagens' => $mensagens, 'sugestao' => $sugestao, 'participa' => $participa]);
    }

    public function responder(Request $request, MensagemInterna $mensagem): RedirectResponse
    {
        $dados = $request->validate(['corpo' => ['required', 'string', 'max:20000']]);
        $usuario = $request->user();
        $raiz = $mensagem->resposta_a_id ? MensagemInterna::query()->findOrFail($mensagem->resposta_a_id) : $mensagem;
        $conversa = MensagemInterna::query()->with('destinatarios:id')->whereKey($raiz->id)->orWhere('resposta_a_id', $raiz->id)->get();

        // Responde a todos que participam da conversa.
        $participantes = $conversa->flatMap(fn (MensagemInterna $item) => [$item->remetente_id, ...$item->destinatarios->pluck('id')])->unique();
        abort_unless($participantes->contains($usuario->id), 403);

        $resposta = MensagemInterna::create(['remetente_id' => $usuario->id, 'assunto' => $raiz->assunto, 'corpo' => $dados['corpo'], 'resposta_a_id' => $raiz->id, 'processo_id' => $raiz->processo_id]);
        $this->entregar($resposta, $participantes->reject(fn (int $id): bool => $id === $usuario->id)->values()->all(), $usuario);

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
            Avisos::paraUsuario($usuario, 'mensagem_interna', 'Mensagem de '.$remetente->name, Str::limit($mensagem->assunto ?? $mensagem->corpo, 120), ['mensagem_id' => $mensagem->id]);
        }
    }
}
