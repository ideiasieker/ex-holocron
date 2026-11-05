<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Jobs\ImportarAstreaJob;
use App\Models\ImportacaoExterna;
use App\Models\RevisaoImportacao;
use App\Services\AreasHolocron;
use App\Services\Auditoria;
use App\Services\BancoHolocron;
use App\Services\EstadoImportacaoAstrea;
use App\Services\ExportacaoCompletaSistema;
use App\Services\UsuariosDoAstrea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            'estado' => EstadoImportacaoAstrea::ler(),
            'emAndamento' => EstadoImportacaoAstrea::emAndamento(),
            'tabelasLimpaveis' => app(BancoHolocron::class)->tabelasLimpaveis(),
            'areas' => $this->resumoDasAreas(),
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

    /**
     * Baixa o banco inteiro do Holocron (zip com um .jsonl por tabela).
     */
    public function exportarBanco(Request $request, BancoHolocron $banco): BinaryFileResponse
    {
        $this->exigirAdministrador($request);
        $caminho = $banco->exportar();

        app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'banco_holocron', dadosDepois: ['arquivo' => basename($caminho)]);

        return response()->download($caminho, basename($caminho))->deleteFileAfterSend();
    }

    /**
     * Exportação completa: banco, código, arquivos do armazenamento e .env, para instalar em outro lugar.
     * O arquivo contém dados de clientes e senhas: só administradores, e é apagado do servidor após o download.
     */
    public function exportarCompleto(Request $request, BancoHolocron $banco): BinaryFileResponse
    {
        $this->exigirAdministrador($request);
        $caminho = app(ExportacaoCompletaSistema::class)->gerar($banco);

        app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'sistema_completo', dadosDepois: ['arquivo' => basename($caminho)]);

        return response()->download($caminho, basename($caminho))->deleteFileAfterSend();
    }

    /**
     * Apaga os dados do escritório e os usuários, menos a conta de quem executa.
     */
    public function limparBanco(Request $request, BancoHolocron $banco): RedirectResponse
    {
        $this->exigirAdministrador($request);

        if (EstadoImportacaoAstrea::emAndamento()) {
            return back()->withErrors(['limpeza' => 'Há uma importação do Astrea em andamento. Espere terminar para limpar o banco.']);
        }

        $dados = $request->validate([
            'confirmacao' => ['required', 'in:LIMPAR BANCO'],
            'backup' => ['accepted'],
        ], [
            'confirmacao.in' => 'Digite LIMPAR BANCO exatamente para confirmar.',
            'backup.accepted' => 'Confirme que baixou a exportação antes de limpar.',
        ]);

        $contagens = $banco->limpar($request->user());

        app(Auditoria::class)->registrar(
            acao: AcaoAuditoria::Excluir,
            entidade: 'banco_holocron',
            dadosDepois: ['apagados' => array_sum($contagens), 'tabelas' => $contagens],
        );

        return redirect()->route('configuracoes.importacao-astrea.index')
            ->with('status', 'Banco limpo: '.number_format(array_sum($contagens), 0, ',', '.').' registros apagados. Configurações, integrações e catálogos foram mantidos.');
    }

    /**
     * Recebe os zips do Astrea (total primeiro; diferenciais depois) e enfileira a importação.
     */
    public function importarAstrea(Request $request): RedirectResponse
    {
        $this->exigirAdministrador($request);

        if (EstadoImportacaoAstrea::emAndamento()) {
            return back()->withErrors(['astrea' => 'Já há uma importação do Astrea em andamento.']);
        }

        // Com a base já importada, só os diferenciais são necessários; sem base, o total é obrigatório.
        $baseExiste = ImportacaoExterna::query()->exists();

        $dados = $request->validate([
            'total' => [$baseExiste ? 'nullable' : 'required', 'file', 'extensions:zip', 'max:512000'],
            'diferenciais' => ['nullable', 'array'],
            'diferenciais.*' => ['file', 'extensions:zip', 'max:512000'],
            'criar_usuarios' => ['nullable', 'boolean'],
            'senha_padrao' => ['required_if:criar_usuarios,1', 'nullable', 'string', Password::defaults()],
            'senha_padrao_confirmacao' => ['required_with:senha_padrao', 'same:senha_padrao'],
        ], [
            'senha_padrao.required_if' => 'Informe a senha padrão para os novos usuários.',
            'senha_padrao_confirmacao.same' => 'As senhas não conferem.',
            'total.required' => 'Envie o backup total: ainda não há base importada.',
        ]);

        if (($dados['total'] ?? null) === null && empty($dados['diferenciais'] ?? [])) {
            return back()->withErrors(['astrea' => 'Envie um backup total ou os diferenciais.']);
        }

        // Antes de gravar os zips: se os usuários falharem, nada fica para trás.
        $mensagemUsuarios = '';
        if ($request->boolean('criar_usuarios') && ($dados['total'] ?? null) !== null) {
            $criados = $this->criarUsuariosDoTotal($dados['total'], $dados['senha_padrao'], app(UsuariosDoAstrea::class));
            $mensagemUsuarios = " Usuários criados: {$criados}.";
        }

        $pasta = 'importacoes-astrea/'.Str::uuid();
        $disco = Storage::disk('local');
        if (($dados['total'] ?? null) !== null) {
            $disco->putFileAs($pasta, $dados['total'] ?? null, '1-total.zip');
        }

        $diferenciais = collect($dados['diferenciais'] ?? [])
            ->sortBy(fn (UploadedFile $arquivo): string => $arquivo->getClientOriginalName(), SORT_NATURAL)
            ->values();

        foreach ($diferenciais as $indice => $arquivo) {
            $disco->putFileAs($pasta, $arquivo, '2-diferencial-'.str_pad((string) ($indice + 1), 3, '0', STR_PAD_LEFT).'.zip');
        }

        EstadoImportacaoAstrea::gravar([
            'status' => EstadoImportacaoAstrea::EM_FILA,
            'enviado_em' => now()->toIso8601String(),
            'arquivos' => array_merge(($dados['total'] ?? null) ? [($dados['total'] ?? null)?->getClientOriginalName()] : [], $diferenciais->map(fn (UploadedFile $arquivo): string => $arquivo->getClientOriginalName())->all()),
            'contagem' => null,
            'erro' => null,
        ]);

        ImportarAstreaJob::dispatch($disco->path($pasta));

        return redirect()->route('configuracoes.importacao-astrea.index')
            ->with('status', 'Backups enviados.'.$mensagemUsuarios.' A importação entrou na fila; a situação aparece nesta tela.');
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

    /**
     * Cria os usuários do Astrea a partir do zip total, com a senha padrão. A pasta temporária
     * (com os CSVs) é apagada ao final.
     */
    private function criarUsuariosDoTotal(UploadedFile $total, string $senha, UsuariosDoAstrea $usuarios): int
    {
        $destino = Storage::disk('local')->path('importacoes-astrea/usuarios-'.Str::uuid());
        mkdir($destino, 0700, true);

        try {
            $pasta = $usuarios->extrairDoZip($total->getRealPath(), $destino);

            if ($pasta === null) {
                throw ValidationException::withMessages(['criar_usuarios' => 'Não achei Usuário.csv no backup total.']);
            }

            return $usuarios->criar($usuarios->planejar($pasta)['novos'], $senha);
        } finally {
            File::deleteDirectory($destino);
        }
    }

    /**
     * @return list<array{chave: string, rotulo: string, registros: int}>
     */
    private function resumoDasAreas(): array
    {
        $areas = app(AreasHolocron::class);

        return collect(AreasHolocron::chaves())
            ->map(fn (string $chave): array => ['chave' => $chave, 'rotulo' => AreasHolocron::rotulo($chave), 'registros' => $areas->registros($chave)])
            ->all();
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
