<?php

namespace App\Http\Controllers;

use App\Services\Cronometro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Cronômetro da topbar (tarefa D2). Iniciar exige escolher tarefa ou
 * atividade e processo ou caso, o que entra com a tela de Timesheet (Fase 3).
 */
class CronometroController extends Controller
{
    public function parar(Request $request, Cronometro $cronometro): RedirectResponse
    {
        try {
            $registro = $cronometro->parar($request->user());
        } catch (LogicException $erro) {
            throw ValidationException::withMessages(['cronometro' => $erro->getMessage()]);
        }

        return back()->with('status', "Cronômetro parado: {$registro->minutos} min em \"{$registro->atividade}\".");
    }
}
