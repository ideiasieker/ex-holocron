<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\ConexaoOneDrive;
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
