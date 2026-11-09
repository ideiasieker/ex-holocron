<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Models\DisparoConfiguracao;
use App\Models\DisparoModelo;
use App\Services\Auditoria;
use App\Services\Disparos;
use App\Support\HtmlEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tela Configurações › Integrações › Disparos de e-mail: ligado, destinatários, antecedência e textos
 * de cada tipo de e-mail automático. Só administradores.
 */
class DisparosEmailController extends Controller
{
    public function index(Request $request): View
    {
        $this->exigirAdministrador($request);

        $itens = collect(Disparos::catalogo())->map(fn (array $definicao, string $tipo): array => [
            'tipo' => $tipo,
            'definicao' => $definicao,
            'config' => Disparos::configuracao($tipo),
        ])->values();

        return view('configuracoes.disparos-email', [
            'itens' => $itens,
            'variaveis' => Disparos::VARIAVEIS,
            'modelos' => DisparoModelo::query()->orderBy('nome')->get(),
            'gatilhos' => DisparoModelo::GATILHOS,
        ]);
    }

    public function salvar(Request $request, string $tipo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $definicao = Disparos::catalogo()[$tipo] ?? abort(404);

        $dados = $request->validate([
            'ativo' => ['nullable', 'boolean'],
            'destinatarios' => ['nullable', 'array'],
            'destinatarios.*' => ['string', Rule::in(['cliente', 'usuario', 'responsavel', 'administrador'])],
            'antecedencia_horas' => ['nullable', 'integer', 'min:1', 'max:168'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['nullable', 'string', 'max:60000'],
            'secoes' => ['nullable', 'array'],
            'secoes.*' => ['string', Rule::in(array_keys(Disparos::SECOES_RESUMO))],
            'rotulos' => ['nullable', 'array'],
            'rotulos.*' => ['nullable', 'string', 'max:80'],
            'formatos' => ['nullable', 'array'],
            'formatos.*' => ['nullable', 'string', 'max:300'],
            'separadores' => ['nullable', 'array'],
            'separadores.*' => ['nullable', 'boolean'],
        ]);

        if (isset($definicao['secoes_opcionais']) && $definicao['corpo'] !== '' && ! str_contains((string) ($dados['corpo'] ?? ''), '{resumo}')) {
            return back()->withInput()->withErrors(['corpo' => 'Inclua {resumo} no texto: é ali que entram as seções escolhidas.']);
        }

        DisparoConfiguracao::query()->updateOrCreate(['tipo' => $tipo], [
            'secoes' => isset($definicao['secoes_opcionais'])
                ? array_values(array_intersect(array_unique($dados['secoes'] ?? []), $definicao['secoes_opcionais']))
                : null,
            'aparencia' => isset($definicao['secoes_opcionais'])
                ? [
                    'rotulos' => array_filter(array_intersect_key($dados['rotulos'] ?? [], array_flip($definicao['secoes_opcionais'])), fn ($rotulo): bool => filled($rotulo)),
                    'formatos' => array_filter(array_intersect_key($dados['formatos'] ?? [], array_flip($definicao['secoes_opcionais'])), fn ($formato): bool => filled($formato)),
                    'separadores' => array_map(fn ($marcado): bool => (bool) $marcado, array_intersect_key($dados['separadores'] ?? [], array_flip($definicao['secoes_opcionais']))),
                ]
                : null,
            'ativo' => $request->boolean('ativo'),
            'destinatarios' => $definicao['editavel_destinatarios']
                ? array_values(array_intersect(array_unique($dados['destinatarios'] ?? []), ['responsavel', 'administrador']))
                : $definicao['destinatarios'],
            'antecedencia_horas' => $definicao['antecedencia_horas'] !== null
                ? (int) ($dados['antecedencia_horas'] ?? $definicao['antecedencia_horas'])
                : null,
            'assunto' => $dados['assunto'],
            'corpo' => $definicao['corpo'] !== '' ? HtmlEmail::sanitizar((string) ($dados['corpo'] ?? '')) : $definicao['corpo'],
        ]);

        return back()->with('status', 'Configuração de "'.$definicao['rotulo'].'" salva.');
    }

    public function criarModelo(Request $request): RedirectResponse
    {
        $this->exigirAdministrador($request);

        DisparoModelo::query()->create($this->dadosDoModelo($request));

        return back()->with('status', 'Modelo criado.');
    }

    public function salvarModelo(Request $request, DisparoModelo $modelo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $modelo->update($this->dadosDoModelo($request));

        return back()->with('status', 'Modelo "'.$modelo->nome.'" salvo.');
    }

    public function excluirModelo(Request $request, DisparoModelo $modelo): RedirectResponse
    {
        $this->exigirAdministrador($request);

        $dados = $request->validate(['motivo' => ['required', 'string', 'max:255']]);

        $nome = $modelo->nome;
        $modelo->update(['ativo' => false]);
        $modelo->motivo_exclusao = $dados['motivo'];
        $modelo->delete();

        return back()->with('status', 'Modelo "'.$nome.'" excluído. Os envios já feitos continuam no histórico.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosDoModelo(Request $request): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'gatilho' => ['required', Rule::in(array_keys(DisparoModelo::GATILHOS))],
            'ativo' => ['nullable', 'boolean'],
            'antecedencia_horas' => ['required', 'integer', 'min:1', 'max:720'],
            'assunto' => ['required', 'string', 'max:255'],
            'corpo' => ['required', 'string', 'max:60000'],
        ]);

        return [
            'nome' => $dados['nome'],
            'gatilho' => $dados['gatilho'],
            'ativo' => $request->boolean('ativo'),
            'antecedencia_horas' => (int) $dados['antecedencia_horas'],
            'destinatarios' => ['cliente'],
            'assunto' => $dados['assunto'],
            'corpo' => HtmlEmail::sanitizar($dados['corpo']),
        ];
    }

    /**
     * Imagem do editor de disparos (D62): fica no disco público, com nome aleatório.
     */
    public function enviarImagem(Request $request): JsonResponse
    {
        $this->exigirAdministrador($request);

        $dados = $request->validate([
            'imagem' => ['required', 'file', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048'],
        ], ['imagem.max' => 'A imagem pode ter no máximo 2 MB.', 'imagem.mimes' => 'Envie uma imagem png, jpg, gif ou webp.']);

        $extensao = mb_strtolower($dados['imagem']->extension());
        $caminho = $dados['imagem']->storeAs('disparos/imagens', Str::uuid().'.'.$extensao, 'public');

        app(Auditoria::class)->registrar(acao: AcaoAuditoria::Criar, entidade: 'disparo_imagem', dadosDepois: ['arquivo' => $caminho]);

        return response()->json(['url' => asset('storage/'.$caminho)]);
    }

    private function exigirAdministrador(Request $request): void
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador configura os disparos de e-mail.');
    }
}
