<?php

namespace App\Http\Controllers;

use App\Support\Menu;
use Illuminate\View\View;

/**
 * Página provisória dos itens do menu e do botão "+" que ainda não têm tela (Fase 3).
 */
class EmConstrucaoController extends Controller
{
    /**
     * Atalhos do botão "+" da topbar (tarefa D2).
     *
     * @var array<string, string>
     */
    public const ATALHOS_CRIAR = [
        'nova-tarefa' => 'Nova tarefa',
        'novo-evento' => 'Novo evento',
        'nova-audiencia' => 'Nova audiência',
    ];

    public function __invoke(string $item): View
    {
        $titulo = self::ATALHOS_CRIAR[$item] ?? Menu::rotuloPorSlug($item);

        abort_if($titulo === null, 404);

        return view('em-construcao', ['titulo' => $titulo]);
    }
}
