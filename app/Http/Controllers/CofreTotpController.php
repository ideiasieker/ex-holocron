<?php

namespace App\Http\Controllers;

use App\Enums\AcaoAuditoria;
use App\Models\CofreTotpConta;
use App\Services\Auditoria;
use App\Services\CofreTotp;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Código TOTP exibido pelo ícone da topbar (D63). Gera o código só quando a conta é selecionada.
 */
class CofreTotpController extends Controller
{
    public function codigo(CofreTotpConta $conta, CofreTotp $cofre): JsonResponse
    {
        Gate::authorize('ver-registro', $conta);

        return response()->json($cofre->gerarCodigo($conta));
    }

    /**
     * Registra na auditoria que o código foi copiado. O código em si nunca é gravado.
     */
    public function copia(CofreTotpConta $conta, Auditoria $auditoria): JsonResponse
    {
        Gate::authorize('ver-registro', $conta);

        $auditoria->registrarModelo(AcaoAuditoria::CopiarCodigoTotp, $conta, dadosDepois: ['copiado_em' => now()->toDateTimeString()]);

        return response()->json(['ok' => true]);
    }
}
