<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\Lancamento;
use App\Models\User;
use App\Support\Exportacao;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Extrato individual da remuneração de estagiários: salários lançados com o estagiário indicado.
 */
class FinanceiroEstagiarioController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'estagiario' => ['nullable', 'integer', 'exists:users,id'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $de = Carbon::parse($filtros['de'] ?? now()->startOfYear())->startOfDay();
        $ate = Carbon::parse($filtros['ate'] ?? now()->endOfYear())->endOfDay();

        $consulta = Lancamento::query()
            ->with('estagiario:id,name')
            ->whereNotNull('estagiario_id')
            ->whereBetween('data_competencia', [$de, $ate])
            ->when($filtros['estagiario'] ?? null, fn ($c, $id) => $c->where('estagiario_id', $id))
            ->orderBy('data_competencia')
            ->orderBy('id');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $consulta->get()->map(fn (Lancamento $lancamento): array => [
                $lancamento->estagiario?->name,
                $lancamento->data_competencia?->format('d/m/Y'),
                $lancamento->descricao,
                $lancamento->situacao->rotulo(),
                (float) $lancamento->valor,
            ])->all();

            return Exportacao::responder($formato, 'remuneracao-estagiarios-'.$de->format('Y-m-d').'-a-'.$ate->format('Y-m-d'), 'Remuneração de estagiários', ['Estagiário', 'Competência', 'Descrição', 'Situação', 'Valor'], $linhas, 'Período: '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y'));
        }

        $lancamentos = $consulta->get();

        return view('financeiro.estagiarios', [
            'lancamentos' => $lancamentos,
            'totais' => $lancamentos->groupBy('estagiario_id')->map(fn ($grupo) => (float) $grupo->sum('valor')),
            'estagiarios' => User::query()->where('perfil', Perfil::Estagiario)->orderBy('name')->get(['id', 'name']),
            'filtros' => $filtros,
            'de' => $de,
            'ate' => $ate,
        ]);
    }
}
