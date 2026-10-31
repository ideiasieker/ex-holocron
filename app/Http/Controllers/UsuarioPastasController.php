<?php

namespace App\Http\Controllers;

use App\Exceptions\OneDriveException;
use App\Models\ConexaoOneDrive;
use App\Models\PastaLiberada;
use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\OneDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pastas do OneDrive que cada usuário vê em Arquivos (D60): as automáticas,
 * pelos processos em que está associado, e as liberadas aqui pelo
 * administrador. Revogar só corta o acesso no Holocron; nada é apagado.
 */
class UsuarioPastasController extends Controller
{
    public function __construct(private OneDrive $onedrive, private AcessoArquivos $acesso) {}

    public function index(Request $request, User $usuario): View
    {
        $liberadas = PastaLiberada::query()->where('usuario_id', $usuario->id)->orderBy('nome')->get();
        $raiz = $this->acesso->raiz();
        $pasta = (string) $request->query('pasta', (string) $raiz);
        $caminho = [];
        $pastas = [];
        $erro = null;

        if ($raiz !== null) {
            try {
                $caminho = $this->onedrive->caminho($pasta, $raiz) ?? abort(404);
                $caminho[0]['name'] = (string) ConexaoOneDrive::atual()?->raiz_caminho;
                $pastas = array_values(array_filter($this->onedrive->filhos($pasta), fn (array $item): bool => isset($item['folder'])));
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('usuarios.pastas', [
            'usuario' => $usuario,
            'veTudo' => $this->acesso->veTudo($usuario),
            'automaticas' => array_diff_key($this->acesso->pastasDoUsuario($usuario), $liberadas->pluck('nome', 'item_id')->all()),
            'liberadas' => $liberadas,
            'caminho' => $caminho,
            'pastas' => $pastas,
            'idsLiberados' => $liberadas->pluck('item_id')->flip(),
            'conectado' => $raiz !== null,
            'erro' => $erro,
        ]);
    }

    public function store(Request $request, User $usuario): RedirectResponse
    {
        $dados = $request->validate(['item' => ['required', 'string', 'max:200'], 'pasta' => ['nullable', 'string', 'max:200']]);
        $voltar = route('usuarios.pastas', [$usuario, 'pasta' => $dados['pasta'] ?? null]);
        $raiz = $this->acesso->raiz() ?? abort(404);

        try {
            $caminho = $this->onedrive->caminho($dados['item'], $raiz) ?? abort(404);
        } catch (OneDriveException $erro) {
            return redirect()->to($voltar)->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $nome = end($caminho)['name'];

        PastaLiberada::query()->firstOrCreate(
            ['usuario_id' => $usuario->id, 'item_id' => $dados['item']],
            ['nome' => $nome, 'caminho' => Str::limit(implode(' › ', array_column($caminho, 'name')), 990), 'liberado_por' => $request->user()->id],
        );

        return redirect()->to($voltar)->with('status', "\"{$nome}\" liberada para {$usuario->name}.");
    }

    public function destroy(Request $request, User $usuario, PastaLiberada $pastaLiberada): RedirectResponse
    {
        abort_unless($pastaLiberada->usuario_id === $usuario->id, 404);

        $pastaLiberada->excluir('Acesso revogado pelo administrador.');

        return redirect()->route('usuarios.pastas', [$usuario, 'pasta' => $request->input('pasta')])->with('status', "Acesso a \"{$pastaLiberada->nome}\" revogado.");
    }
}
