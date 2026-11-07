<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FichaDoUsuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Meus dados: cada usuário altera o próprio cadastro e envia a foto que aparece
 * no lugar do avatar. A troca de senha usa a tela de Segurança da conta (senha
 * atual e código do 2FA).
 */
class PerfilDadosController extends Controller
{
    private const DISCO = 'local';

    private const PASTA_FOTOS = 'fotos-usuarios';

    public function edit(Request $request): View
    {
        $usuario = $request->user();

        return view('perfil.dados', [
            'usuario' => $usuario,
            'ficha' => app(FichaDoUsuario::class)->garantir($usuario),
            'podeEditarFicha' => Gate::allows('contatos.editar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'oab_numero' => ['nullable', 'string', 'max:20'],
            'oab_uf' => ['nullable', 'string', 'size:2'],
        ]);

        $usuario->update($dados);

        return redirect()->route('perfil.dados')->with('status', 'Dados atualizados.');
    }

    public function salvarFoto(Request $request): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.mimes' => 'A foto precisa ser JPG, PNG ou WEBP.',
            'foto.max' => 'A foto pode ter no máximo 2 MB.',
        ]);

        $usuario = $request->user();
        $anterior = $usuario->foto_caminho;
        $caminho = $request->file('foto')->store(self::PASTA_FOTOS, self::DISCO);

        $usuario->forceFill(['foto_caminho' => $caminho])->save();

        if ($anterior !== null) {
            Storage::disk(self::DISCO)->delete($anterior);
        }

        return redirect()->route('perfil.dados')->with('status', 'Foto atualizada.');
    }

    public function removerFoto(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->foto_caminho !== null) {
            Storage::disk(self::DISCO)->delete($usuario->foto_caminho);
            $usuario->forceFill(['foto_caminho' => null])->save();
        }

        return redirect()->route('perfil.dados')->with('status', 'Foto removida.');
    }

    /**
     * Serve a foto de um usuário a quem já está autenticado no sistema.
     */
    public function foto(User $usuario): StreamedResponse|Response
    {
        if ($usuario->foto_caminho === null || ! Storage::disk(self::DISCO)->exists($usuario->foto_caminho)) {
            abort(404);
        }

        return Storage::disk(self::DISCO)->response($usuario->foto_caminho);
    }
}
