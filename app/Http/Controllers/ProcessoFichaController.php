<?php

namespace App\Http\Controllers;

use App\Enums\EtapaProcesso;
use App\Enums\LadoAdvogado;
use App\Enums\Perfil;
use App\Enums\Polo;
use App\Enums\TipoVinculoProcesso;
use App\Models\AdvogadoVinculado;
use App\Models\Andamento;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Qualificacao;
use App\Services\CapaDataJud;
use App\Services\Processos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

/**
 * Ações da ficha do processo: partes, advogados, andamento manual e
 * marcação de importante (núcleo D-56, D-63, D-17a; especificação 8.1).
 */
class ProcessoFichaController extends Controller
{
    public function __construct(private Processos $processos) {}

    public function vincular(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $dados = $request->validateWithBag('parte', [
            'contato_id' => ['required', 'integer', Rule::exists('contatos', 'id')->whereNull('deleted_at')],
            'qualificacao_id' => ['required', 'integer', Rule::exists('qualificacoes', 'id')->where('ativo', true)->whereNull('deleted_at')],
            'polo' => ['nullable', Rule::enum(Polo::class)],
        ], ['contato_id.required' => 'Escolha o contato.']);

        try {
            $this->processos->vincular(
                $processo,
                Contato::query()->findOrFail($dados['contato_id']),
                Qualificacao::query()->findOrFail($dados['qualificacao_id']),
                Polo::tryFrom((string) ($dados['polo'] ?? '')),
            );
        } catch (LogicException $erro) {
            return back()->withErrors(['contato_id' => $erro->getMessage()], 'parte');
        }

        return $this->voltar($processo, 'informacoes', 'Parte incluída.');
    }

    public function desvincular(Processo $processo, int $vinculo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        try {
            $this->processos->desvincular($processo, $vinculo);
        } catch (LogicException $erro) {
            return back()->withErrors(['parte' => $erro->getMessage()]);
        }

        return $this->voltar($processo, 'informacoes', 'Parte retirada.');
    }

    public function alterarPolo(Request $request, Processo $processo, int $vinculo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $dados = $request->validate(['polo' => ['nullable', Rule::enum(Polo::class)]]);

        try {
            $this->processos->alterarPolo($processo, $vinculo, Polo::tryFrom((string) ($dados['polo'] ?? '')));
        } catch (LogicException $erro) {
            return back()->withErrors(['parte' => $erro->getMessage()]);
        }

        return $this->voltar($processo, 'informacoes', 'Polo atualizado.');
    }

    public function adicionarAdvogado(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $dados = $request->validateWithBag('advogado', [
            'lado' => ['required', Rule::enum(LadoAdvogado::class)],
            'usuario_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('ativo', true)],
            'nome_externo' => ['nullable', 'required_without:usuario_id', 'string', 'max:255'],
            'oab_numero' => ['nullable', 'string', 'max:20'],
            'oab_uf' => ['nullable', 'string', 'size:2'],
        ], ['nome_externo.required_without' => 'Escolha um usuário do escritório ou informe o nome do advogado.']);

        $processo->advogados()->create([
            'lado' => $dados['lado'],
            'usuario_id' => $dados['usuario_id'] ?? null,
            'nome_externo' => filled($dados['usuario_id'] ?? null) ? null : $dados['nome_externo'],
            'oab_numero' => $dados['oab_numero'] ?? null,
            'oab_uf' => filled($dados['oab_uf'] ?? null) ? mb_strtoupper($dados['oab_uf']) : null,
        ]);

        return $this->voltar($processo, 'informacoes', 'Advogado incluído.');
    }

    public function removerAdvogado(Processo $processo, AdvogadoVinculado $advogado): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $advogado->excluir('Retirado da ficha do processo.');

        return $this->voltar($processo, 'informacoes', 'Advogado retirado.');
    }

    /**
     * Texto completo de um andamento, aberto no lightbox a partir do histórico.
     */
    public function mostrarAndamento(Processo $processo, Andamento $andamento): View
    {
        Gate::authorize('ver-registro', $processo);

        return view('processos.andamento', [
            'processo' => $processo,
            'andamento' => $andamento,
        ]);
    }

    public function registrarAndamento(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $dados = $request->validateWithBag('andamento', [
            'data' => ['required', 'date', 'before_or_equal:now'],
            'descricao' => ['required', 'string', 'max:10000'],
        ], ['data.before_or_equal' => 'O andamento não pode ter data futura.']);

        try {
            $this->processos->registrarAndamento($processo, Carbon::parse($dados['data']), $dados['descricao']);
        } catch (LogicException $erro) {
            return back()->withErrors(['descricao' => $erro->getMessage()], 'andamento')->withInput();
        }

        return $this->voltar($processo, 'andamentos', 'Andamento registrado.');
    }

    /**
     * Aprova ou recusa a troca de um dado da capa que veio do DataJud. Só administrador ou advogado principal.
     */
    public function decidirPendenciaDataJud(Request $request, Processo $processo, string $pendencia): RedirectResponse
    {
        $usuario = $request->user();

        if (! in_array($usuario->perfil, [Perfil::Administrador, Perfil::AdvogadoPrincipal], true)) {
            abort(403);
        }

        $dados = $request->validate(['acao' => ['required', 'in:aprovar,recusar']]);
        $aviso = DatabaseNotification::query()->whereKey($pendencia)->whereNull('read_at')->firstOrFail();

        if ((int) $aviso->data['processo_id'] !== $processo->id) {
            abort(404);
        }

        $capa = app(CapaDataJud::class);
        $dados['acao'] === 'aprovar' ? $capa->aprovar($aviso) : $capa->recusar($aviso);

        return $this->voltar($processo, 'andamentos', $dados['acao'] === 'aprovar' ? 'Troca aprovada.' : 'Troca recusada.');
    }

    /**
     * Liga um processo existente como recurso, desdobramento ou apenso deste.
     */
    public function vincularProcesso(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $dados = $request->validateWithBag('vinculo', [
            'processo_vinculado_id' => ['required', 'integer', Rule::exists('processos', 'id')->whereNull('deleted_at')],
            'tipo' => ['required', Rule::enum(TipoVinculoProcesso::class)],
            'observacao' => ['nullable', 'string', 'max:255'],
        ], ['processo_vinculado_id.required' => 'Escolha o processo.']);

        $vinculado = Processo::query()->findOrFail($dados['processo_vinculado_id']);
        Gate::authorize('ver-registro', $vinculado);

        try {
            $this->processos->vincularProcessos($processo, $vinculado, TipoVinculoProcesso::from($dados['tipo']), $dados['observacao'] ?? null, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['processo_vinculado_id' => $erro->getMessage()], 'vinculo');
        }

        return $this->voltar($processo, 'informacoes', 'Processo vinculado.');
    }

    public function desfazerVinculo(Processo $processo, int $vinculo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $registro = ProcessoVinculo::query()
            ->whereKey($vinculo)
            ->where(fn ($consulta) => $consulta->where('processo_principal_id', $processo->id)->orWhere('processo_id', $processo->id))
            ->firstOrFail();

        $this->processos->desfazerVinculo($registro);

        return $this->voltar($processo, 'informacoes', 'Vínculo desfeito.');
    }

    /**
     * Marcação pessoal: qualquer um que vê o processo pode marcar (núcleo D-31).
     */
    public function alternarImportante(Request $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('ver-registro', $processo);

        $marcado = $this->processos->alternarImportante($processo, $request->user());

        return back()->with('status', $marcado ? 'Processo marcado como importante.' : 'Marcação de importante retirada.');
    }

    /**
     * Etiquetas aplicadas pela lista de processos. Cada mudança é salva na hora.
     */
    public function etiquetas(Request $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('processos.editar');
        Gate::authorize('ver-registro', $processo);

        Etiqueta::sincronizar($processo, $request);

        return back()->with('status', 'Etiquetas salvas.');
    }

    public function transformarEmProcesso(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        if ($processo->etapa !== EtapaProcesso::Fazer) {
            return back()->withErrors(['numero_cnj' => 'Só um caso pode virar processo.']);
        }

        $dados = $request->validate(['numero_cnj' => ['nullable', 'string', 'max:40']]);

        try {
            $this->processos->transformarEmProcesso($processo, $dados['numero_cnj'] ?? null, $request->user());
        } catch (LogicException $erro) {
            return back()->withErrors(['numero_cnj' => $erro->getMessage()])->withInput();
        }

        return back()->with('status', 'Caso transformado em processo.');
    }

    public function transformarEmCaso(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        if ($processo->etapa === EtapaProcesso::Fazer) {
            return back()->withErrors(['numero_cnj' => 'Este registro já é um caso.']);
        }

        $this->processos->transformarEmCaso($processo, $request->user());

        return back()->with('status', 'Processo transformado em caso.');
    }

    public function alternarFavorito(Request $request, Processo $processo): RedirectResponse
    {
        Gate::authorize('ver-registro', $processo);

        $resultado = $processo->favoritadoPor()->toggle($request->user()->id);
        $favoritado = $resultado['attached'] !== [];

        return back()->with('status', $favoritado ? 'Processo favoritado.' : 'Processo removido dos favoritos.');
    }

    /**
     * Vincula ou desvincula o processo ao DataJud. Vinculado: as movimentações são consultadas automaticamente.
     * Não afeta as publicações do DJEN, que continuam entrando sempre.
     */
    public function alternarVinculoDataJud(Request $request, Processo $processo): RedirectResponse
    {
        $this->exigirEdicao($processo);

        $monitorado = $processo->monitoramento;

        if ($monitorado === null) {
            return $this->voltar($processo, 'informacoes', 'Este processo não tem número CNJ, então não pode ser vinculado ao DataJud.');
        }

        $vinculado = $request->boolean('vinculado');

        // Ao vincular, a próxima consulta cai em um horário sorteado nos próximos dias, dentro da janela.
        $monitorado->update([
            'ativo' => $vinculado,
            'proxima_consulta_em' => null,
        ]);

        return $this->voltar($processo, 'informacoes', $vinculado ? 'Processo vinculado ao DataJud.' : 'Processo desvinculado do DataJud. As publicações do DJEN continuam chegando.');
    }

    private function exigirEdicao(Processo $processo): void
    {
        Gate::authorize('processos.editar');
        Gate::authorize('ver-registro', $processo);
    }

    private function voltar(Processo $processo, string $aba, string $mensagem): RedirectResponse
    {
        return redirect()->to(route('processos.show', $processo).'?aba='.$aba)->with('status', $mensagem);
    }
}
