<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Http\Controllers\Controller;
use App\Models\PermissaoPerfil;
use App\Models\PermissaoUsuario;
use App\Models\User;
use App\Services\Permissoes;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Configurações › Permissões. Três abas: Perfis (matriz por perfil), Contas (lista de usuários)
 * e Permissões do usuário (exceções de uma conta). As linhas são os itens do menu, em blocos recolhíveis.
 */
class PermissoesController extends Controller
{
    private const ABAS = ['perfis', 'contas', 'usuario'];

    public function index(Request $request, Permissoes $permissoes): View
    {
        $aba = in_array($request->query('aba'), self::ABAS, true) ? (string) $request->query('aba') : 'perfis';
        $perfil = Perfil::tryFrom((string) $request->query('perfil')) ?? Perfil::cases()[0];
        $usuario = $aba === 'usuario' && $request->filled('usuario') ? User::query()->find($request->integer('usuario')) : null;
        $alvo = $usuario ?? new User(['perfil' => $perfil, 'ativo' => true]);

        return view('configuracoes.permissoes.index', [
            'aba' => $aba,
            'perfil' => $perfil,
            'usuario' => $usuario,
            'contas' => $aba === 'contas' ? User::query()->orderBy('name')->paginate(50)->withQueryString() : null,
            'usuarios' => $aba === 'usuario' ? User::query()->orderBy('name')->get() : collect(),
            'grade' => $aba === 'perfis' || ($aba === 'usuario' && $usuario !== null)
                ? $this->grade($alvo, $permissoes, $usuario !== null)
                : null,
        ]);
    }

    public function salvarPerfis(Request $request): RedirectResponse
    {
        $perfil = Perfil::from($request->validate(['perfil' => ['required', Rule::enum(Perfil::class)]])['perfil']);
        $marcadas = $request->input('permitido', []);

        foreach ($this->chavesDePermissao() as $chave => $acoes) {
            foreach ($acoes as $acao) {
                if (! isset($marcadas[$chave][$acao->value])) {
                    continue;
                }

                $permitido = (bool) $marcadas[$chave][$acao->value];

                // O administrador nunca perde Configurações, para não se trancar fora.
                if ($perfil === Perfil::Administrador && $chave === Modulo::Configuracoes->value) {
                    $permitido = true;
                }

                $linha = PermissaoPerfil::query()->firstOrNew(['perfil' => $perfil->value, 'modulo' => $chave, 'acao' => $acao->value]);

                if (! $linha->exists || $linha->permitido !== $permitido) {
                    $linha->permitido = $permitido;
                    $linha->save();
                }
            }
        }

        return redirect()->route('configuracoes.permissoes', ['aba' => 'perfis', 'perfil' => $perfil->value])
            ->with('status', 'Permissões do perfil '.$perfil->rotulo().' salvas.');
    }

    public function salvarUsuario(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->perfil === Perfil::Administrador) {
            return back()->withErrors(['usuario' => 'O administrador tem todas as permissões e não recebe exceções.']);
        }

        $marcadas = $request->input('permitido', []);

        foreach ($this->chavesDePermissao() as $chave => $acoes) {
            foreach ($acoes as $acao) {
                if (! isset($marcadas[$chave][$acao->value])) {
                    continue;
                }

                $valor = match ($marcadas[$chave][$acao->value]) {
                    'liberar' => true,
                    'remover' => false,
                    default => null,
                };

                $this->gravarExcecao($usuario, $chave, $acao, $valor);
            }
        }

        return redirect()->route('configuracoes.permissoes', ['aba' => 'usuario', 'usuario' => $usuario->id])
            ->with('status', "Permissões de {$usuario->name} salvas.");
    }

    /**
     * Linhas do menu em blocos, com as células de cada item. Os módulos de um item compartilhado
     * só são editáveis na primeira linha em que aparecem; as demais mostram o valor.
     *
     * @return array{blocos: list<array<string, mixed>>, semMenu: list<array<string, mixed>>}
     */
    private function grade(User $alvo, Permissoes $permissoes, bool $porUsuario): array
    {
        $base = new User(['perfil' => $alvo->perfil, 'ativo' => true]);
        $excecoes = $porUsuario && $alvo->exists
            ? PermissaoUsuario::query()->where('usuario_id', $alvo->id)->get()
                ->mapWithKeys(fn (PermissaoUsuario $linha): array => [$linha->chave.'.'.$linha->acao->value => $linha->permitido])
                ->all()
            : [];

        $celula = function (string $campo, string $chave, AcaoPermissao $acao, ?Modulo $modulo, bool $editavel) use ($alvo, $base, $permissoes, $excecoes, $porUsuario): array {
            return [
                'campo' => $campo,
                'rotulo' => $acao->rotulo(),
                'editavel' => $editavel,
                'efetivo' => $modulo !== null ? $permissoes->pode($alvo, $modulo, $acao) : $permissoes->podeItem($alvo, $chave),
                'padrao' => $modulo !== null ? $permissoes->pode($base, $modulo, $acao) : $permissoes->podeItem($base, $chave),
                'excecao' => $porUsuario ? ($excecoes[$chave.'.'.$acao->value] ?? null) : null,
            ];
        };

        $celulasDoModulo = function (Modulo $modulo, bool $editavel) use ($celula): array {
            $celulas = [];

            foreach (AcaoPermissao::cases() as $acao) {
                $celulas[$acao->value] = $celula("permitido[{$modulo->value}][{$acao->value}]", $modulo->value, $acao, $modulo, $editavel);
            }

            return $celulas;
        };

        $vistos = [];
        $blocos = [];

        foreach (Menu::blocosDePermissao() as $grupo) {
            $linhas = [];

            foreach ($grupo['itens'] as $item) {
                $modulo = $item['modulo'];
                $editavelModulo = $modulo !== null && ! in_array($modulo->value, $vistos, true);

                if ($modulo !== null) {
                    $vistos[] = $modulo->value;
                }

                $linhas[] = [
                    'chave' => $item['chave'],
                    'rotulo' => $item['rotulo'],
                    'acessar' => $celula("permitido[{$item['chave']}][acessar]", $item['chave'], AcaoPermissao::Acessar, null, true),
                    'modulo' => $modulo?->rotulo(),
                    'celulas' => $modulo !== null ? $celulasDoModulo($modulo, $editavelModulo) : null,
                ];
            }

            $blocos[] = [
                'chave' => $grupo['chave'],
                'rotulo' => $grupo['rotulo'],
                'estado' => $grupo['estado'],
                'linhas' => $linhas,
            ];
        }

        $semMenu = [];

        foreach (Modulo::cases() as $modulo) {
            if (in_array($modulo->value, $vistos, true)) {
                continue;
            }

            $semMenu[] = [
                'chave' => $modulo->value,
                'rotulo' => $modulo->rotulo(),
                'celulas' => $celulasDoModulo($modulo, true),
            ];
        }

        return ['blocos' => $blocos, 'semMenu' => $semMenu];
    }

    /**
     * Chaves gravadas por perfil e por usuário, com as ações de cada uma: itens do menu (acessar) e módulos.
     *
     * @return array<string, list<AcaoPermissao>>
     */
    private function chavesDePermissao(): array
    {
        $chaves = [];

        foreach (Menu::blocosDePermissao() as $grupo) {
            foreach ($grupo['itens'] as $item) {
                $chaves[$item['chave']] = [AcaoPermissao::Acessar];
            }
        }

        foreach (Modulo::cases() as $modulo) {
            $chaves[$modulo->value] = AcaoPermissao::cases();
        }

        return $chaves;
    }

    private function gravarExcecao(User $usuario, string $chave, AcaoPermissao $acao, ?bool $valor): void
    {
        $linha = PermissaoUsuario::query()->firstOrNew(['usuario_id' => $usuario->id, 'chave' => $chave, 'acao' => $acao->value]);

        if ((! $linha->exists && $valor === null) || ($linha->exists && $linha->permitido === $valor)) {
            return;
        }

        $linha->permitido = $valor;
        $linha->save();
    }
}
