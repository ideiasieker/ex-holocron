<?php

namespace App\Http\Controllers;

use App\Models\Contato;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto do contato. A imagem fica no storage privado; o banco guarda só o caminho.
 */
class ContatoFotoController extends Controller
{
    private const DISCO = 'local';

    private const PASTA = 'fotos-contatos';

    public function store(Request $request, Contato $contato): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.mimes' => 'A foto precisa ser JPG, PNG ou WEBP.',
            'foto.max' => 'A foto pode ter no máximo 2 MB.',
        ]);

        $anterior = $contato->foto_caminho;
        $caminho = $request->file('foto')->store(self::PASTA, self::DISCO);

        $contato->forceFill(['foto_caminho' => $caminho])->save();

        if ($anterior !== null) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return back()->with('status', 'Foto do contato atualizada.');
    }

    public function show(Contato $contato): Response|StreamedResponse
    {
        if ($contato->foto_caminho === null || ! Storage::disk(self::DISCO)->exists($contato->foto_caminho)) {
            abort(404);
        }

        return Storage::disk(self::DISCO)->response($contato->foto_caminho);
    }

    public function destroy(Contato $contato): RedirectResponse
    {
        if ($contato->foto_caminho !== null) {
            Storage::disk(self::DISCO)->delete($contato->foto_caminho);
            $contato->forceFill(['foto_caminho' => null])->save();
        }

        return back()->with('status', 'Foto do contato removida.');
    }
}
