<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\Perfil;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Caixa;
use App\Models\CategoriaLancamento;
use App\Models\ConexaoOneDrive;
use App\Models\RegraRateio;
use App\Models\RegraRetencao;
use App\Models\User;
use App\Services\ExtratoFinanceiro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configurações › Financeiro: pasta do OneDrive onde ficam os extratos mensais e os lançamentos.
 */
class FinanceiroConfiguracaoController extends Controller
{
    public function index(Request $request): View
    {
        return view('configuracoes.financeiro', [
            'caixasLista' => Caixa::query()->orderBy('nome')->get(),
            'caixasExcluidas' => Caixa::onlyTrashed()->orderBy('nome')->get(),
            'caixas' => Caixa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'regras' => RegraRetencao::query()->with('caixaDestino:id,nome')->orderBy('nome')->get(),
            'regrasRateio' => RegraRateio::query()->with(['itens', 'area'])->orderBy('nome')->get(),
            'areas' => Area::query()->orderBy('nome')->get(['id', 'nome']),
            'estagiarios' => User::query()->where('perfil', Perfil::Estagiario)->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'categorias' => CategoriaLancamento::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'eh_salario']),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'conexao' => ConexaoOneDrive::atual(),
        ]);
    }

    /**
     * Gera agora os arquivos do mês anterior (o mesmo que o agendamento do dia 1º faz).
     */
    public function arquivar(ExtratoFinanceiro $extratos): RedirectResponse
    {
        if (ConexaoOneDrive::atual()?->financeiro_item_id === null) {
            return back()->withErrors(['financeiro' => 'Escolha a pasta do financeiro antes de arquivar.']);
        }

        $enviados = $extratos->arquivarMes(now()->subMonthNoOverflow()->startOfMonth());

        return back()->with('status', "{$enviados} arquivo(s) enviado(s) ao OneDrive.");
    }
}
