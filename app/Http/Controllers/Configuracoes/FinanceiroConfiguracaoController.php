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
use App\Support\DatasPagamento;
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
    /**
     * Datas de pagamento de salário, comissão e excedente de comissões. Só o administrador.
     */
    public function salvarDatasPagamento(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador altera as datas de pagamento.');

        $dados = $request->validate([
            'salario' => ['required', 'integer', 'between:1,31'],
            'comissao' => ['required', 'integer', 'between:1,31'],
            'excedente_comissao' => ['required', 'in:ultimo'.implode('', array_map(fn (int $dia): string => ','.$dia, range(1, 31)))],
        ]);

        DatasPagamento::salvar([
            'salario' => (int) $dados['salario'],
            'comissao' => (int) $dados['comissao'],
            'excedente_comissao' => $dados['excedente_comissao'] === 'ultimo' ? 'ultimo' : (int) $dados['excedente_comissao'],
        ]);

        return redirect()->route('configuracoes.financeiro.index')->with('status', 'Datas de pagamento salvas.');
    }

    public function arquivar(ExtratoFinanceiro $extratos): RedirectResponse
    {
        if (ConexaoOneDrive::atual()?->financeiro_item_id === null) {
            return back()->withErrors(['financeiro' => 'Escolha a pasta do financeiro antes de arquivar.']);
        }

        $enviados = $extratos->arquivarMes(now()->subMonthNoOverflow()->startOfMonth());

        return back()->with('status', "{$enviados} arquivo(s) enviado(s) ao OneDrive.");
    }
}
