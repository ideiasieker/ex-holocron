<?php

namespace App\Http\Controllers;

use App\Support\Menu;
use Illuminate\View\View;

/**
 * Página provisória dos itens do menu que ainda não têm tela (Fase 3).
 */
class EmConstrucaoController extends Controller
{
    public function __invoke(string $item): View
    {
        $titulo = Menu::rotuloPorSlug($item);

        abort_if($titulo === null, 404);

        return view('em-construcao', ['titulo' => $titulo]);
    }
}
