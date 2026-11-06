<?php

namespace App\Http\Controllers;

use App\Models\CofreTotpConta;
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
}
