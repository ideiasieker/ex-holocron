<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Temporário: baixa o JSON das ligações do Astrea para conferência. Só administradores.
 * O arquivo é gerado, enviado e apagado do servidor logo depois. Remover após a conferência.
 */
class AstreaLigacoesController extends Controller
{
    public function download(): BinaryFileResponse
    {
        $caminho = sys_get_temp_dir().DIRECTORY_SEPARATOR.'astrea-ligacoes-'.Str::random(12).'.json';

        Artisan::call('astrea:exportar-ligacoes', ['arquivo' => $caminho]);

        return response()->download($caminho, 'astrea-ligacoes.json')->deleteFileAfterSend(true);
    }
}
