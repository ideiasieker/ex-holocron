<?php

namespace App\Http\Controllers;

use App\Models\Caixa;
use App\Models\TransferenciaCaixa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Transferências entre caixas: quem acessa o financeiro solicita; só o administrador aprova ou recusa.
 * Só a transferência aprovada entra nos saldos.
 */
class FinanceiroTransferenciaController extends Controller
{
    public function index(Request $request): View
    {
        return view('financeiro.transferencias', [
            'caixas' => Caixa::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
            'pendentes' => TransferenciaCaixa::query()->where('situacao', TransferenciaCaixa::PENDENTE)->with(['origem:id,nome', 'destino:id,nome', 'solicitante:id,name'])->oldest('id')->get(),
            'historico' => TransferenciaCaixa::query()->whereIn('situacao', [TransferenciaCaixa::APROVADA, TransferenciaCaixa::RECUSADA])->with(['origem:id,nome', 'destino:id,nome', 'solicitante:id,name'])->latest('decidido_em')->limit(30)->get(),
            'admin' => $request->user()->eAdministrador(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'caixa_origem_id' => ['required', 'integer', 'exists:caixas,id', 'different:caixa_destino_id'],
            'caixa_destino_id' => ['required', 'integer', 'exists:caixas,id'],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'data' => ['required', 'date'],
            'descricao' => ['required', 'string', 'max:255'],
        ]);

        TransferenciaCaixa::query()->create([
            ...$dados,
            'situacao' => TransferenciaCaixa::PENDENTE,
            'solicitado_por' => $request->user()->id,
        ]);

        return back()->with('status', 'Transferência solicitada. Ela conta nos saldos depois da aprovação do administrador.');
    }

    public function aprovar(Request $request, TransferenciaCaixa $transferencia): RedirectResponse
    {
        abort_unless($request->user()->eAdministrador(), 403, 'Só o administrador aprova transferências.');
        abort_unless($transferencia->situacao === TransferenciaCaixa::PENDENTE, 422, 'Esta transferência já foi decidida.');

        $transferencia->update(['situacao' => TransferenciaCaixa::APROVADA, 'decidido_por' => $request->user()->id, 'decidido_em' => Carbon::now()]);

        return back()->with('status', 'Transferência aprovada.');
    }

    public function recusar(Request $request, TransferenciaCaixa $transferencia): RedirectResponse
    {
        abort_unless($request->user()->eAdministrador(), 403, 'Só o administrador recusa transferências.');
        abort_unless($transferencia->situacao === TransferenciaCaixa::PENDENTE, 422, 'Esta transferência já foi decidida.');

        $transferencia->update(['situacao' => TransferenciaCaixa::RECUSADA, 'decidido_por' => $request->user()->id, 'decidido_em' => Carbon::now()]);

        return back()->with('status', 'Transferência recusada.');
    }
}
