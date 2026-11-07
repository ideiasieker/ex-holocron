<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Services\NomesDuplicados;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Relatório de nomes duplicados, só para o Administrador.
 */
class NomesDuplicadosController extends Controller
{
    public function index(Request $request, NomesDuplicados $duplicados): View
    {
        abort_unless($request->user()->perfil === Perfil::Administrador, 403);

        return view('configuracoes.nomes-duplicados', [
            'contatos' => $duplicados->contatos(),
            'processos' => $duplicados->processos(),
        ]);
    }
}
