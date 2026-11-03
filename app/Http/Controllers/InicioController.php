<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoRateio;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoBeneficiario;
use App\Models\CategoriaLancamento;
use App\Models\LancamentoRateio;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Área de Trabalho (especificação 8.1): três KPIs clicáveis (tarefas, publicações,
 * prazos e audiências) e, abaixo, as tarefas abertas, a agenda da semana e as
 * notificações. Sempre do próprio usuário, reaproveitando a Agenda.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $tipos = ['audiencia', 'prazo', 'tarefa', 'evento'];
        $proximos = $agenda->itens($usuario, today(), today()->addDays(7), $tipos, [$usuario->id]);
        $atrasados = $agenda->atrasados($usuario, ['prazo', 'tarefa'], [$usuario->id]);

        $tarefasAbertas = Tarefa::query()
            ->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($usuario->id))
            ->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento]);

        $prazosEAudiencias = $proximos->whereIn('tipo', ['prazo', 'audiencia']);

        $honorarios = $this->honorariosAReceber($usuario);

        $kpisHonorarios = $honorarios['relacionado'] ? [[
            'rotulo' => 'A receber (honorários)',
            'valor' => 'R$ '.number_format($honorarios['total'], 2, ',', '.'),
            'subtitulo' => 'não pagos ou sem baixa',
            'url' => Gate::allows('financeiro.acessar') ? route('financeiro.honorarios') : null,
        ]] : [];

        return view('inicio', [
            'kpis' => [
                [
                    'rotulo' => 'Tarefas',
                    'valor' => (clone $tarefasAbertas)->count(),
                    'subtitulo' => 'abertas',
                    'url' => route('tarefas.index'),
                ],
                [
                    'rotulo' => 'Publicações',
                    'valor' => Publicacao::query()->where('situacao', SituacaoPublicacao::NaoTratada)->count(),
                    'subtitulo' => 'a tratar',
                    'url' => route('publicacoes.index'),
                ],
                [
                    'rotulo' => 'Prazos e Audiências',
                    'valor' => $prazosEAudiencias->count(),
                    'subtitulo' => $atrasados->count() > 0 ? $atrasados->count().' atrasados' : 'nos próximos 7 dias',
                    'alerta' => $atrasados->count() > 0,
                    'url' => route('prazos-audiencias.index'),
                ],
                ...$kpisHonorarios,
            ],
            'tarefasAbertas' => (clone $tarefasAbertas)->orderBy('data')->limit(10)->get(['id', 'codigo_publico', 'descricao', 'data', 'situacao']),
            'agenda' => $proximos->take(10),
            'notificacoes' => $usuario->notifications()->limit(8)->get(),
        ]);
    }

    /**
     * Honorários do usuário que ainda não foram pagos ou dados como baixa (previsto, retido ou liberado).
     * Pagamentos de salário ficam de fora. "relacionado" indica se há algum honorário dele, pago ou não.
     *
     * @return array{total: float, relacionado: bool}
     */
    private function honorariosAReceber(User $usuario): array
    {
        $honorarios = LancamentoRateio::query()
            ->where('beneficiario_tipo', TipoBeneficiario::Usuario)
            ->where('beneficiario_id', $usuario->id)
            ->whereHas('lancamento', fn ($consulta) => $consulta
                ->where('honorario', true)
                ->where(fn ($categoria) => $categoria
                    ->whereNull('categoria')
                    ->orWhereNotIn('categoria', CategoriaLancamento::query()->where('eh_salario', true)->pluck('nome'))));

        return [
            'total' => (float) (clone $honorarios)
                ->whereIn('situacao', [SituacaoRateio::Previsto, SituacaoRateio::Retido, SituacaoRateio::Liberado])
                ->sum('valor_aplicado'),
            'relacionado' => $honorarios->exists(),
        ];
    }
}
