<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Enums\SituacaoLancamento;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoLancamento;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Lancamento;
use App\Models\LancamentoRateio;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\Timesheet;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Relatórios (bloco F): os 10 do menu, por período, na tela e em CSV.
 * Os que têm valores são só de Administrador e Advogado Principal (D45).
 */
class RelatorioController extends Controller
{
    /**
     * @var array<string, array{titulo: string, financeiro: bool}>
     */
    public const RELATORIOS = [
        'area' => ['titulo' => 'Por área', 'financeiro' => false],
        'audiencias' => ['titulo' => 'Audiências', 'financeiro' => false],
        'advogado' => ['titulo' => 'Por advogado', 'financeiro' => true],
        'cliente' => ['titulo' => 'Por cliente', 'financeiro' => true],
        'estagiario' => ['titulo' => 'Por estagiário', 'financeiro' => false],
        'indicacao' => ['titulo' => 'Indicações', 'financeiro' => true],
        'honorarios' => ['titulo' => 'Honorários', 'financeiro' => true],
        'impostos' => ['titulo' => 'Impostos', 'financeiro' => true],
        'tarefas' => ['titulo' => 'Tarefas', 'financeiro' => false],
        'atendimentos' => ['titulo' => 'Atendimentos', 'financeiro' => false],
    ];

    public function show(Request $request, string $relatorio): View|Response|StreamedResponse|BinaryFileResponse
    {
        abort_unless(isset(self::RELATORIOS[$relatorio]), 404);
        Gate::authorize(self::RELATORIOS[$relatorio]['financeiro'] ? 'relatorios_financeiros.acessar' : 'relatorios.acessar');

        $filtros = $request->validate(['de' => ['nullable', 'date'], 'ate' => ['nullable', 'date', 'after_or_equal:de']]);
        $de = Carbon::parse($filtros['de'] ?? today()->startOfMonth())->startOfDay();
        $ate = Carbon::parse($filtros['ate'] ?? today()->endOfMonth())->endOfDay();

        [$colunas, $linhas] = $this->{$relatorio}($de, $ate);
        $nomeArquivo = "relatorio-{$relatorio}-{$de->format('Y-m-d')}-a-{$ate->format('Y-m-d')}";
        $titulo = self::RELATORIOS[$relatorio]['titulo'];

        if (in_array($request->query('formato'), ['pdf', 'imprimir'], true)) {
            $html = view('relatorios.impressao', [
                'titulo' => $titulo,
                'colunas' => $colunas,
                'linhas' => $linhas,
                'de' => $de,
                'ate' => $ate,
                'imprimirAoAbrir' => $request->query('formato') === 'imprimir',
            ])->render();

            if ($request->query('formato') === 'imprimir') {
                return response($html);
            }

            $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'landscape');
            $pdf->render();

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'.pdf"']);
        }

        if ($request->query('formato') === 'xlsx') {
            $planilha = new Spreadsheet;
            $aba = $planilha->getActiveSheet();
            $aba->fromArray($colunas, null, 'A1');
            $aba->fromArray($linhas, null, 'A2');

            return response()->streamDownload(function () use ($planilha): void {
                (new Xlsx($planilha))->save('php://output');
            }, $nomeArquivo.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        if ($request->query('formato') === 'docx') {
            $documento = new PhpWord;
            $secao = $documento->addSection();
            $secao->addTitle($titulo, 1);
            $secao->addText('Período: '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y'));
            $tabela = $secao->addTable(['borderSize' => 6, 'borderColor' => 'BBBBBB', 'width' => 100 * 50, 'unit' => 'pct']);
            $tabela->addRow();
            foreach ($colunas as $coluna) {
                $tabela->addCell()->addText($coluna, ['bold' => true]);
            }
            foreach ($linhas as $linha) {
                $tabela->addRow();
                foreach ($linha as $valor) {
                    $tabela->addCell()->addText(is_float($valor) ? number_format($valor, 2, ',', '.') : (string) $valor);
                }
            }

            $arquivo = tempnam(sys_get_temp_dir(), 'relatorio');
            IOFactory::createWriter($documento, 'Word2007')->save($arquivo);

            return response()->download($arquivo, $nomeArquivo.'.docx')->deleteFileAfterSend();
        }

        if ($request->query('formato') === 'csv') {
            return response()->streamDownload(function () use ($colunas, $linhas): void {
                $saida = fopen('php://output', 'w');
                fwrite($saida, "\xEF\xBB\xBF");
                fputcsv($saida, $colunas, ';');

                foreach ($linhas as $linha) {
                    fputcsv($saida, array_map(fn ($valor): string => is_float($valor) ? number_format($valor, 2, ',', '') : (string) $valor, $linha), ';');
                }

                fclose($saida);
            }, "relatorio-{$relatorio}-{$de->format('Y-m-d')}-a-{$ate->format('Y-m-d')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('relatorios.show', [
            'chave' => $relatorio,
            'titulo' => self::RELATORIOS[$relatorio]['titulo'],
            'colunas' => $colunas,
            'linhas' => $linhas,
            'de' => $de,
            'ate' => $ate,
        ]);
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function area(Carbon $de, Carbon $ate): array
    {
        $contar = fn (string $modelo, string $campo = 'created_at') => $modelo::query()->whereBetween($campo, [$de, $ate])->selectRaw('area_id, count(*) as total')->groupBy('area_id')->pluck('total', 'area_id');
        $atendimentos = $contar(Atendimento::class);
        $casos = $contar(Caso::class);
        $processos = $contar(Processo::class);

        $linhas = Area::query()->orderBy('nome')->get()->map(fn (Area $area): array => [$area->nome, (int) ($atendimentos[$area->id] ?? 0), (int) ($casos[$area->id] ?? 0), (int) ($processos[$area->id] ?? 0)])->all();

        return [['Área', 'Atendimentos', 'Casos', 'Processos'], $linhas];
    }

    private function audiencias(Carbon $de, Carbon $ate): array
    {
        $linhas = Audiencia::query()->with('processo:id,numero_cnj,objeto')->whereBetween('data_hora', [$de, $ate])->orderBy('data_hora')->get()
            ->map(fn (Audiencia $audiencia): array => [$audiencia->data_hora->format('d/m/Y H:i'), $audiencia->tipo?->rotulo() ?? '', $audiencia->processo?->numeroCnjFormatado() ?? $audiencia->processo?->objeto ?? 'Caso', $audiencia->situacao?->rotulo() ?? ''])->all();

        return [['Data', 'Tipo', 'Processo', 'Situação'], $linhas];
    }

    private function advogado(Carbon $de, Carbon $ate): array
    {
        return $this->rateioPor(TipoBeneficiario::Usuario, $de, $ate, 'Advogado');
    }

    private function indicacao(Carbon $de, Carbon $ate): array
    {
        return $this->rateioPor(TipoBeneficiario::Contato, $de, $ate, 'Quem indicou');
    }

    private function cliente(Carbon $de, Carbon $ate): array
    {
        $totais = Lancamento::query()->where('tipo', TipoLancamento::Receita)->whereNotNull('contato_id')->where('situacao', '!=', SituacaoLancamento::Cancelado)
            ->whereBetween('data_competencia', [$de, $ate])
            ->selectRaw("contato_id, sum(valor) as total, sum(case when situacao = 'pago' then valor else 0 end) as recebido")
            ->groupBy('contato_id')->get();
        $nomes = Contato::query()->whereIn('id', $totais->pluck('contato_id'))->pluck('nome', 'id');

        $linhas = $totais->sortByDesc('total')->map(fn ($linha): array => [$nomes[$linha->contato_id] ?? '—', (float) $linha->total, (float) $linha->recebido, (float) $linha->total - (float) $linha->recebido])->values()->all();

        return [['Cliente', 'Faturado', 'Recebido', 'A receber'], $linhas];
    }

    private function estagiario(Carbon $de, Carbon $ate): array
    {
        $linhas = User::query()->where('perfil', Perfil::Estagiario)->orderBy('name')->get()->map(function (User $estagiario) use ($de, $ate): array {
            $tarefas = Tarefa::query()->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($estagiario->id))->whereBetween('data', [$de, $ate]);

            return [
                $estagiario->name,
                (clone $tarefas)->count(),
                (clone $tarefas)->whereIn('situacao', [SituacaoTarefa::Feita, SituacaoTarefa::Concluida])->count(),
                round(Timesheet::query()->where('usuario_id', $estagiario->id)->whereBetween('iniciado_em', [$de, $ate])->sum('minutos') / 60, 1),
            ];
        })->all();

        return [['Estagiário', 'Tarefas no período', 'Feitas ou concluídas', 'Horas lançadas'], $linhas];
    }

    private function honorarios(Carbon $de, Carbon $ate): array
    {
        $linhas = Lancamento::query()->with(['regraRateio:id,nome', 'contato:id,nome'])->where('honorario', true)->whereBetween('data_competencia', [$de, $ate])->orderBy('data_competencia')->get()
            ->map(fn (Lancamento $lancamento): array => [$lancamento->data_competencia->format('d/m/Y'), $lancamento->descricao, $lancamento->contato?->nome ?? '', $lancamento->regraRateio?->nome ?? 'Sem regra', $lancamento->situacao->rotulo(), (float) $lancamento->valor])->all();

        return [['Competência', 'Descrição', 'Cliente', 'Regra', 'Situação', 'Valor'], $linhas];
    }

    /**
     * Base para a apuração: receitas recebidas por mês e despesas por categoria.
     */
    private function impostos(Carbon $de, Carbon $ate): array
    {
        $pagos = Lancamento::query()->where('situacao', SituacaoLancamento::Pago)->whereBetween('data_pagamento', [$de, $ate]);
        $linhas = (clone $pagos)->where('tipo', TipoLancamento::Receita)->get(['data_pagamento', 'valor'])
            ->groupBy(fn (Lancamento $lancamento): string => $lancamento->data_pagamento->format('m/Y'))
            ->map(fn ($grupo, string $mes): array => ['Receita recebida', $mes, (float) $grupo->sum('valor')])->values()->all();

        foreach ((clone $pagos)->where('tipo', TipoLancamento::Despesa)->selectRaw("coalesce(categoria, 'Sem categoria') as categoria, sum(valor) as total")->groupBy('categoria')->get() as $despesa) {
            $linhas[] = ['Despesa: '.$despesa->categoria, $de->format('m/Y').' a '.$ate->format('m/Y'), (float) $despesa->total];
        }

        return [['Item', 'Período', 'Valor'], $linhas];
    }

    private function tarefas(Carbon $de, Carbon $ate): array
    {
        $linhas = User::query()->where('ativo', true)->orderBy('name')->get()->map(function (User $usuario) use ($de, $ate): array {
            $tarefas = Tarefa::query()->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($usuario->id))->whereBetween('data', [$de, $ate]);
            $porSituacao = (clone $tarefas)->selectRaw('situacao, count(*) as total')->groupBy('situacao')->pluck('total', 'situacao');
            $atrasadas = (clone $tarefas)->where('data', '<', today())->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento])->count();

            return [$usuario->name, (int) ($porSituacao['pendente'] ?? 0), (int) ($porSituacao['em_andamento'] ?? 0), (int) ($porSituacao['feita'] ?? 0), (int) ($porSituacao['concluida'] ?? 0), $atrasadas];
        })->filter(fn (array $linha): bool => array_sum(array_slice($linha, 1, 4)) > 0)->values()->all();

        return [['Responsável', 'Pendentes', 'Em andamento', 'Feitas', 'Concluídas', 'Atrasadas'], $linhas];
    }

    private function atendimentos(Carbon $de, Carbon $ate): array
    {
        $linhas = Atendimento::query()->with('area:id,nome')->whereBetween('created_at', [$de, $ate])->orderBy('created_at')->get()
            ->map(fn (Atendimento $atendimento): array => [$atendimento->created_at->format('d/m/Y'), Str::limit((string) $atendimento->descricao, 80), $atendimento->area?->nome ?? '', $atendimento->resultado?->rotulo() ?? 'Em aberto'])->all();

        return [['Data', 'Descrição', 'Área', 'Resultado'], $linhas];
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function rateioPor(TipoBeneficiario $tipo, Carbon $de, Carbon $ate, string $rotulo): array
    {
        $totais = LancamentoRateio::query()->where('beneficiario_tipo', $tipo)
            ->whereHas('lancamento', fn ($consulta) => $consulta->whereBetween('data_competencia', [$de, $ate]))
            ->selectRaw("beneficiario_id, sum(valor_aplicado) as total, sum(case when situacao = 'pago' then valor_aplicado else 0 end) as pago, sum(case when situacao = 'retido' then valor_aplicado else 0 end) as retido")
            ->groupBy('beneficiario_id')->get();
        $nomes = $tipo === TipoBeneficiario::Usuario
            ? User::query()->whereIn('id', $totais->pluck('beneficiario_id'))->pluck('name', 'id')
            : Contato::query()->whereIn('id', $totais->pluck('beneficiario_id'))->pluck('nome', 'id');

        $linhas = $totais->sortByDesc('total')->map(fn ($linha): array => [$nomes[$linha->beneficiario_id] ?? '—', (float) $linha->total, (float) $linha->pago, (float) $linha->retido, (float) $linha->total - (float) $linha->pago])->values()->all();

        return [[$rotulo, 'Honorários', 'Pagos', 'Retidos', 'A pagar'], $linhas];
    }
}
