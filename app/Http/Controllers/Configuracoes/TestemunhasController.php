<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\EscritorioDados;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Configurações › Escritório › Testemunhas: quem pode ser testemunha, a assinatura PNG de cada usuário
 * (guardada no disco privado, fora da internet) e as duas testemunhas padrão dos contratos.
 */
class TestemunhasController extends Controller
{
    public const DISCO = 'local';

    public function index(): View
    {
        return view('configuracoes.testemunhas', [
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(),
            'padrao' => EscritorioDados::atual()->testemunhas_padrao ?? [],
        ]);
    }

    public function salvarUsuario(Request $request, User $usuario): RedirectResponse
    {
        $dados = $request->validate([
            'testemunha' => ['nullable', 'boolean'],
            'assinatura' => ['nullable', 'file', 'mimes:png', 'max:1024'],
        ], ['assinatura.mimes' => 'A assinatura precisa ser um arquivo PNG.', 'assinatura.max' => 'A assinatura pode ter no máximo 1 MB.']);

        $usuario->forceFill(['testemunha' => $request->boolean('testemunha')]);

        if ($request->hasFile('assinatura')) {
            $caminho = 'assinaturas/'.$usuario->codigo_publico.'.png';
            Storage::disk(self::DISCO)->put($caminho, file_get_contents($request->file('assinatura')->getRealPath()));
            $usuario->forceFill(['assinatura_caminho' => $caminho]);
        }

        $usuario->save();

        return back()->with('status', "Dados de {$usuario->name} salvos.");
    }

    public function salvarPadrao(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'testemunhas' => ['required', 'array', 'size:2'],
            'testemunhas.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('testemunha', true)->where('ativo', true)],
        ], ['testemunhas.size' => 'Escolha exatamente duas testemunhas padrão.', 'testemunhas.*.exists' => 'Só usuários marcados como testemunha podem ser escolhidos.']);

        EscritorioDados::query()->firstOrCreate([])->update(['testemunhas_padrao' => array_map('intval', $dados['testemunhas'])]);

        return back()->with('status', 'Testemunhas padrão salvas.');
    }
}
