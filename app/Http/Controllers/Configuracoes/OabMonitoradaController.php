<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\TipoOabMonitorada;
use App\Http\Controllers\Controller;
use App\Models\OabMonitorada;
use App\Models\User;
use App\Models\UsuarioOab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Configurações › Integrações › OABs monitoradas (decisão do administrador em
 * 30/10/2026): advogados e sociedades pesquisados nos canais de publicação,
 * e quem recebe as publicações de cada OAB. A pesquisa nos canais é da
 * Fase 4.
 *
 * Advogado do escritório: a OAB fica no cadastro do usuário; aqui só se diz
 * quem recebe. Advogado de fora e sociedade: a OAB fica aqui.
 */
class OabMonitoradaController extends Controller
{
    public const UFS = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];

    public function index(): View
    {
        $monitoradas = OabMonitorada::query()->with(['usuario', 'destinatarios'])->get()
            ->sortBy(fn (OabMonitorada $oab): string => ($oab->ativo ? '0' : '1').mb_strtolower($oab->nomeExibido()))
            ->values();

        // Advogados do escritório com OAB no cadastro e ainda sem quem receba.
        $semDestinatarios = User::query()
            ->where('ativo', true)
            ->whereNotNull('oab_numero')
            ->whereNotIn('id', $monitoradas->pluck('usuario_id')->filter())
            ->orderBy('name')
            ->get();

        return view('configuracoes.oabs', [
            'monitoradas' => $monitoradas,
            'semDestinatarios' => $semDestinatarios,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name', 'oab_numero', 'oab_uf']),
            'ufs' => self::UFS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validateWithBag('nova', [
            'origem' => ['required', 'in:usuario,externo,sociedade'],
            'usuario_id' => ['nullable', 'required_if:origem,usuario', 'integer', Rule::exists('users', 'id')->where('ativo', true)],
            'nome' => ['nullable', 'required_unless:origem,usuario', 'string', 'max:255'],
            'oab_numero' => ['nullable', 'required_unless:origem,usuario', 'string', 'max:20'],
            'oab_uf' => ['nullable', 'required_with:oab_numero', Rule::in(self::UFS)],
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
        ], [
            'usuario_id.required_if' => 'Escolha o advogado do escritório.',
            'nome.required_unless' => 'Informe o nome.',
            'oab_numero.required_unless' => 'Informe o número da OAB.',
            'oab_uf.required_with' => 'Informe a seccional (UF).',
            'destinatarios.required' => 'Escolha quem recebe as publicações.',
        ]);

        $numero = filled($dados['oab_numero'] ?? null) ? $this->numeroOab($dados['oab_numero']) : null;

        DB::transaction(function () use ($dados, $numero, $request): void {
            if ($dados['origem'] === 'usuario') {
                $usuario = User::query()->findOrFail($dados['usuario_id']);

                $jaTem = OabMonitorada::query()->where('usuario_id', $usuario->id)->get();

                // Mesma OAB já na lista: só troca quem recebe, na linha dele.
                if ($numero === null && $jaTem->isNotEmpty()) {
                    throw ValidationException::withMessages(['usuario_id' => "{$usuario->name} já está na lista. Mude quem recebe na linha dele."])->errorBag('nova');
                }

                $mesmaDoCadastro = $jaTem->isNotEmpty() && $usuario->oab_numero === $numero && $usuario->oab_uf === $dados['oab_uf'];

                if ($numero !== null && ($mesmaDoCadastro || $jaTem->contains(fn (OabMonitorada $o): bool => $o->oab_numero === $numero && $o->oab_uf === $dados['oab_uf']))) {
                    throw ValidationException::withMessages(['oab_numero' => "Esta OAB/{$dados['oab_uf']} {$numero} já está na lista de {$usuario->name}. Mude quem recebe na linha dele."])->errorBag('nova');
                }

                // Outra OAB do mesmo advogado (outra seccional): entra como nova linha dele.
                $outraOab = $numero !== null && filled($usuario->oab_numero) && ! ($usuario->oab_numero === $numero && $usuario->oab_uf === $dados['oab_uf']);

                // Sem OAB no cadastro do usuário: a informada aqui vai para o cadastro dele.
                if (blank($usuario->oab_numero)) {
                    if ($numero === null) {
                        throw ValidationException::withMessages(['oab_numero' => "{$usuario->name} não tem OAB no cadastro. Informe o número e a seccional."])->errorBag('nova');
                    }

                    $this->exigirOabLivre($numero, $dados['oab_uf']);
                    $usuario->update(['oab_numero' => $numero, 'oab_uf' => $dados['oab_uf']]);
                }

                if ($outraOab) {
                    $this->exigirOabLivre($numero, $dados['oab_uf']);
                    UsuarioOab::query()->create(['usuario_id' => $usuario->id, 'oab_numero' => $numero, 'oab_uf' => $dados['oab_uf']]);
                }

                $oab = OabMonitorada::create([
                    'tipo' => TipoOabMonitorada::Advogado,
                    'usuario_id' => $usuario->id,
                    'oab_numero' => $outraOab ? $numero : null,
                    'oab_uf' => $outraOab ? $dados['oab_uf'] : null,
                    'criado_por' => $request->user()->id,
                ]);
            } else {
                $this->exigirOabLivre($numero, $dados['oab_uf']);

                $oab = OabMonitorada::create([
                    'tipo' => $dados['origem'] === 'sociedade' ? TipoOabMonitorada::Sociedade : TipoOabMonitorada::Advogado,
                    'nome' => trim($dados['nome']),
                    'oab_numero' => $numero,
                    'oab_uf' => $dados['oab_uf'],
                    'criado_por' => $request->user()->id,
                ]);
            }

            $oab->destinatarios()->sync(array_map('intval', $dados['destinatarios']));
        });

        return redirect()->route('configuracoes.integracoes.oabs.index')->with('status', 'OAB incluída na pesquisa.');
    }

    public function update(Request $request, OabMonitorada $oab): RedirectResponse
    {
        $dados = $request->validateWithBag('oab'.$oab->id, [
            'destinatarios' => ['required', 'array', 'min:1'],
            'destinatarios.*' => ['integer', Rule::exists('users', 'id')->where('ativo', true)],
            'ativo' => ['boolean'],
        ], ['destinatarios.required' => 'Escolha ao menos uma pessoa para receber as publicações.']);

        $oab->update(['ativo' => $request->boolean('ativo')]);
        $oab->destinatarios()->sync(array_map('intval', $dados['destinatarios']));

        return redirect()->route('configuracoes.integracoes.oabs.index')->with('status', "{$oab->nomeExibido()}: atualizado.");
    }

    public function destroy(Request $request, OabMonitorada $oab): RedirectResponse
    {
        $motivo = $request->validate(
            ['motivo' => ['required', 'string', 'max:500']],
            ['motivo.required' => 'Informe o motivo para tirar da lista.'],
        )['motivo'];

        $oab->excluir($motivo);

        return redirect()->route('configuracoes.integracoes.oabs.index')->with('status', "{$oab->nomeExibido()} saiu da pesquisa.");
    }

    /**
     * "123.456", "123456" ou "12345-a" viram "123456" e "12345-A".
     */
    private function numeroOab(string $numero): string
    {
        return mb_strtoupper(str_replace(['.', ' '], '', trim($numero)));
    }

    private function exigirOabLivre(?string $numero, ?string $uf): void
    {
        $usada = User::query()->where('oab_numero', $numero)->where('oab_uf', $uf)->exists()
            || OabMonitorada::query()->where('oab_numero', $numero)->where('oab_uf', $uf)->exists();

        if ($usada) {
            throw ValidationException::withMessages(['oab_numero' => "A OAB/{$uf} {$numero} já está cadastrada."])->errorBag('nova');
        }
    }
}
