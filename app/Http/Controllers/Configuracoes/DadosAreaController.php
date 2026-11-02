<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\AreasHolocron;
use App\Services\Auditoria;
use App\Services\BancoHolocron;
use App\Services\EstadoImportacaoAstrea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exportar, importar e limpar os dados de uma área do Holocron. Só o administrador.
 */
class DadosAreaController extends Controller
{
    public function exportar(Request $request, string $area, BancoHolocron $banco): BinaryFileResponse
    {
        $this->exigirAdministrador($request);
        $caminho = $banco->exportar($area);

        app(Auditoria::class)->registrar(acao: AcaoAuditoria::Exportar, entidade: 'area_holocron', dadosDepois: ['area' => $area, 'arquivo' => basename($caminho)]);

        return response()->download($caminho, basename($caminho))->deleteFileAfterSend();
    }

    public function importar(Request $request, string $area, AreasHolocron $areas): RedirectResponse
    {
        $this->exigirAdministrador($request);

        if (EstadoImportacaoAstrea::emAndamento()) {
            return back()->withErrors(['area' => 'Há uma importação do Astrea em andamento. Espere terminar.']);
        }

        $dados = $request->validate([
            'arquivo' => ['required', 'file', 'extensions:zip', 'max:512000'],
        ]);

        try {
            $total = $areas->importar($area, $dados['arquivo']->getRealPath());
        } catch (RuntimeException $erro) {
            return back()->withErrors(['area' => $erro->getMessage()]);
        }

        app(Auditoria::class)->registrar(acao: AcaoAuditoria::Criar, entidade: 'area_holocron', dadosDepois: ['area' => $area, 'importados' => $total]);

        return redirect()->route('configuracoes.importacao-astrea.index')
            ->with('status', AreasHolocron::rotulo($area).': '.number_format($total, 0, ',', '.').' registros importados.');
    }

    public function limpar(Request $request, string $area, AreasHolocron $areas): RedirectResponse
    {
        $this->exigirAdministrador($request);

        if (EstadoImportacaoAstrea::emAndamento()) {
            return back()->withErrors(['area' => 'Há uma importação do Astrea em andamento. Espere terminar.']);
        }

        $request->validate([
            'confirmacao' => ['required', 'in:LIMPAR'],
            'backup' => ['accepted'],
        ], [
            'confirmacao.in' => 'Digite LIMPAR para confirmar.',
            'backup.accepted' => 'Confirme que baixou a exportação antes de limpar.',
        ]);

        try {
            $contagens = $areas->limpar($area);
        } catch (RuntimeException $erro) {
            return back()->withErrors(['area' => $erro->getMessage()]);
        }

        app(Auditoria::class)->registrar(
            acao: AcaoAuditoria::Excluir,
            entidade: 'area_holocron',
            dadosDepois: ['area' => $area, 'apagados' => array_sum($contagens), 'tabelas' => $contagens],
        );

        return redirect()->route('configuracoes.importacao-astrea.index')
            ->with('status', AreasHolocron::rotulo($area).' limpa: '.number_format(array_sum($contagens), 0, ',', '.').' registros apagados.');
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador altera os dados.');
    }
}
