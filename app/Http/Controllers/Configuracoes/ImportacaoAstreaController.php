<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\ImportacaoExterna;
use App\Models\RevisaoImportacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Revisão dos dados importados do Astrea. Só o administrador vê e aprova.
 */
class ImportacaoAstreaController extends Controller
{
    /** Tipos revisáveis (o histórico e o registro da própria importação ficam fora). */
    private const TIPOS = [
        'contato' => 'Contatos',
        'processo' => 'Processos',
        'tarefa' => 'Tarefas',
        'evento' => 'Eventos',
        'audiencia' => 'Audiências',
        'publicacao' => 'Publicações',
    ];

    public function index(Request $request): View
    {
        $this->exigirAdministrador($request);
        $this->criarRevisoesPendentes();

        $filtros = $request->validate([
            'tipo' => ['nullable', 'in:'.implode(',', array_keys(self::TIPOS))],
            'status' => ['nullable', 'in:'.implode(',', [RevisaoImportacao::PENDENTE, RevisaoImportacao::APROVADO, RevisaoImportacao::REVISAR])],
        ]);

        $consulta = ImportacaoExterna::query()
            ->where('origem', 'astrea')
            ->whereIn('entidade', array_keys(self::TIPOS))
            ->with(['referencia', 'revisao.aprovador'])
            ->when(filled($filtros['tipo'] ?? null), fn ($c) => $c->where('entidade', $filtros['tipo']))
            ->when(filled($filtros['status'] ?? null), fn ($c) => $c->whereHas('revisao', fn ($r) => $r->where('status', $filtros['status'])))
            ->orderBy('entidade')
            ->orderBy('id');

        $contagens = RevisaoImportacao::query()
            ->join('importacoes_externas', 'importacoes_externas.id', '=', 'revisoes_importacao.importacao_externa_id')
            ->where('importacoes_externas.origem', 'astrea')
            ->selectRaw('importacoes_externas.entidade, revisoes_importacao.status, count(*) as total')
            ->groupBy('importacoes_externas.entidade', 'revisoes_importacao.status')
            ->get();

        return view('configuracoes.importacao-astrea', [
            'registros' => $consulta->paginate(50)->withQueryString(),
            'filtros' => $filtros,
            'tipos' => self::TIPOS,
            'contagens' => $contagens,
            'ultimaImportacao' => ImportacaoExterna::query()->where('origem', 'astrea')->latest('updated_at')->value('updated_at'),
        ]);
    }

    public function aprovar(Request $request, RevisaoImportacao $revisao): RedirectResponse
    {
        $this->exigirAdministrador($request);
        $this->marcar($revisao, RevisaoImportacao::APROVADO, $request);

        return back()->with('status', 'Registro aprovado.');
    }

    public function revisar(Request $request, RevisaoImportacao $revisao): RedirectResponse
    {
        $this->exigirAdministrador($request);
        $dados = $request->validate(['observacao' => ['nullable', 'string', 'max:500']]);
        $this->marcar($revisao, RevisaoImportacao::REVISAR, $request, $dados['observacao'] ?? null);

        return back()->with('status', 'Registro marcado para revisar.');
    }

    /**
     * Aprova todos os pendentes de um tipo (ou de todos, quando não há tipo).
     */
    public function aprovarLote(Request $request): RedirectResponse
    {
        $this->exigirAdministrador($request);
        $dados = $request->validate(['tipo' => ['nullable', 'in:'.implode(',', array_keys(self::TIPOS))]]);

        $ids = RevisaoImportacao::query()
            ->where('status', RevisaoImportacao::PENDENTE)
            ->whereHas('importacao', fn ($i) => $i->where('origem', 'astrea')->when(filled($dados['tipo'] ?? null), fn ($q) => $q->where('entidade', $dados['tipo'])))
            ->pluck('id');

        RevisaoImportacao::query()->whereIn('id', $ids)->update([
            'status' => RevisaoImportacao::APROVADO,
            'aprovado_por' => $request->user()->id,
            'aprovado_em' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', $ids->count().' registros aprovados.');
    }

    private function marcar(RevisaoImportacao $revisao, string $status, Request $request, ?string $observacao = null): void
    {
        $revisao->update([
            'status' => $status,
            'observacao' => $observacao,
            'aprovado_por' => $status === RevisaoImportacao::APROVADO ? $request->user()->id : null,
            'aprovado_em' => $status === RevisaoImportacao::APROVADO ? Carbon::now() : null,
        ]);
    }

    /**
     * Cria a revisão de cada registro importado que ainda não tem uma.
     * Registro já ligado a um cadastro do Holocron entra aprovado (ligação automática);
     * sem ligação, fica pendente para o administrador decidir.
     */
    private function criarRevisoesPendentes(): void
    {
        ImportacaoExterna::query()
            ->where('origem', 'astrea')
            ->whereIn('entidade', array_keys(self::TIPOS))
            ->whereDoesntHave('revisao')
            ->chunkById(500, function ($importacoes): void {
                $agora = now();
                RevisaoImportacao::query()->insert($importacoes->map(fn (ImportacaoExterna $importacao): array => [
                    'importacao_externa_id' => $importacao->id,
                    'status' => $importacao->referencia_id === null ? RevisaoImportacao::PENDENTE : RevisaoImportacao::APROVADO,
                    'observacao' => $importacao->referencia_id === null ? null : 'Ligado automaticamente na importação.',
                    'aprovado_em' => $importacao->referencia_id === null ? null : $agora,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ])->all());
            });
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador revisa a importação.');
    }

    /**
     * Nome legível do registro importado, para a lista.
     */
    public static function rotuloDo(?Model $registro): string
    {
        if ($registro === null) {
            return '—';
        }

        return (string) ($registro->nome ?? $registro->titulo ?? (method_exists($registro, 'numeroCnjFormatado') ? $registro->numeroCnjFormatado() : null) ?? $registro->numero_processo_bruto ?? $registro->descricao ?? '#'.$registro->getKey());
    }
}
