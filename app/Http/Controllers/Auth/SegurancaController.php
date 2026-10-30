<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\Auditoria;
use App\Services\DoisFatores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Segurança da própria conta: situação do 2FA e novos códigos de recuperação.
 */
class SegurancaController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.seguranca', ['usuario' => $request->user()]);
    }

    /**
     * Gera novos códigos de recuperação. Os anteriores deixam de valer.
     */
    public function regenerarCodigos(Request $request, DoisFatores $doisFatores, Auditoria $auditoria): RedirectResponse
    {
        $request->validate(['codigo' => ['required', 'string']]);

        $usuario = $request->user();

        if (! $doisFatores->verificar($usuario, $request->string('codigo')->toString())) {
            throw ValidationException::withMessages([
                'codigo' => 'Código inválido. Confira o código no aplicativo autenticador e tente de novo.',
            ]);
        }

        $codigos = $doisFatores->trocarCodigosRecuperacao($usuario);

        $auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: 'users',
            entidadeId: $usuario->id,
            entidadeCodigoPublico: $usuario->codigo_publico,
            dadosDepois: ['dois_fatores' => 'novos_codigos_recuperacao'],
        );

        return redirect()->route('dois-fatores.codigos')->with(DoisFatores::SESSAO_CODIGOS, $codigos);
    }
}
