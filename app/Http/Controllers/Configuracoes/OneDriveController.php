<?php

namespace App\Http\Controllers\Configuracoes;

use App\Enums\PerfilContato;
use App\Exceptions\OneDriveException;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use App\Support\NormalizadorBusca;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Configurações › Integrações › OneDrive (D02; especificação 8.2; D58):
 * conectar a conta do escritório, escolher a pasta raiz (com validação de
 * acesso) e dizer a pasta de cada área dentro de PROCESSOS.
 */
class OneDriveController extends Controller
{
    public function __construct(private OneDrive $onedrive) {}

    public function index(Request $request): View
    {
        $conexao = ConexaoOneDrive::atual();
        // O navegador escolhe a raiz ou a pasta de modelos; a de modelos começa na raiz.
        $alvo = match ((string) $request->query('escolher')) {
            'modelos' => 'modelos',
            '1', 'raiz' => 'raiz',
            default => null,
        };
        $pasta = (string) $request->query('pasta', $alvo === 'modelos' && $conexao?->raiz_item_id ? $conexao->raiz_item_id : 'root');
        $pastas = [];
        $atual = null;
        $erro = null;

        if ($conexao?->refresh_token && $alvo !== null) {
            try {
                $atual = $pasta === 'root' ? ['id' => 'root', 'name' => 'Meus arquivos', 'parentReference' => []] : $this->onedrive->dados($pasta);
                $pastas = array_values(array_filter($this->onedrive->filhos($pasta), fn (array $item): bool => isset($item['folder'])));
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('configuracoes.onedrive', [
            'configurado' => $this->onedrive->configurado(),
            'conexao' => $conexao,
            'escolhendo' => $alvo,
            'atual' => $atual,
            'pastas' => $pastas,
            'erro' => $erro,
            'areas' => Area::query()->orderBy('nome')->get(),
            'sequencias' => DB::table('sequencias_pasta')->pluck('ultimo', 'prefixo'),
        ]);
    }

    public function conectar(Request $request): RedirectResponse
    {
        if (! $this->onedrive->configurado()) {
            return back()->withErrors(['onedrive' => 'Faltam ONEDRIVE_CLIENT_ID e ONEDRIVE_CLIENT_SECRET no .env deste ambiente (pelo painel do EasyPanel).']);
        }

        $estado = Str::random(40);
        $request->session()->put('onedrive_estado', $estado);

        return redirect()->away($this->onedrive->urlDeAutorizacao($estado));
    }

    /**
     * Volta do login da Microsoft. O "state" protege contra conexão forjada.
     */
    public function retorno(Request $request): RedirectResponse
    {
        $esperado = $request->session()->pull('onedrive_estado');

        if (blank($esperado) || ! hash_equals($esperado, (string) $request->query('state'))) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => 'O retorno do login não confere. Tente conectar de novo.']);
        }

        if ($request->filled('error')) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => 'A Microsoft não autorizou: '.$request->query('error_description', $request->query('error'))]);
        }

        try {
            $conexao = $this->onedrive->conectar((string) $request->query('code'), $request->user());
        } catch (OneDriveException $erro) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => $erro->getMessage()]);
        }

        return redirect()->route('configuracoes.onedrive.index', $conexao->raiz_item_id ? [] : ['escolher' => 1])
            ->with('status', "OneDrive conectado: {$conexao->conta_email}.".($conexao->raiz_item_id ? '' : ' Agora escolha a pasta raiz.'));
    }

    /**
     * Pasta raiz: o sistema confere que consegue listar a pasta antes de gravar.
     */
    public function raiz(Request $request): RedirectResponse
    {
        $item = $this->pastaEscolhida($request);

        if ($item instanceof RedirectResponse) {
            return $item;
        }

        $this->onedrive->conexao()->update(['raiz_item_id' => $item['id'], 'raiz_caminho' => $item['caminho']]);

        return redirect()->route('configuracoes.onedrive.index')->with('status', "Pasta raiz: {$item['caminho']}. Os vínculos usam o id da pasta, então renomear ou mover lá não perde nada.");
    }

    /**
     * Pasta dos modelos de documentos (Documentos › Modelos).
     */
    public function modelos(Request $request): RedirectResponse
    {
        $item = $this->pastaEscolhida($request);

        if ($item instanceof RedirectResponse) {
            return $item;
        }

        $this->onedrive->conexao()->update(['modelos_item_id' => $item['id'], 'modelos_caminho' => $item['caminho']]);

        return redirect()->route('configuracoes.onedrive.index')->with('status', "Pasta de modelos: {$item['caminho']}.");
    }

    /**
     * Confere que o item é uma pasta que o sistema consegue listar.
     *
     * @return array{id: string, caminho: string}|RedirectResponse
     */
    private function pastaEscolhida(Request $request): array|RedirectResponse
    {
        $dados = $request->validate(['item_id' => ['required', 'string', 'max:200']]);

        try {
            $item = $this->onedrive->dados($dados['item_id']);

            if (! isset($item['folder'])) {
                throw new OneDriveException('Escolha uma pasta, não um arquivo.');
            }

            $this->onedrive->filhos($item['id']);
        } catch (OneDriveException $erro) {
            return back()->withErrors(['onedrive' => $erro->getMessage()]);
        }

        return [
            'id' => $item['id'],
            'caminho' => trim(Str::after((string) ($item['parentReference']['path'] ?? ''), 'root:').'/'.$item['name'], '/'),
        ];
    }

    /**
     * Pasta de cada área dentro de PROCESSOS (especificação 8.3), ex.: "CR" e "CR - CRIMINAL".
     */
    public function areas(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'areas' => ['array'],
            'areas.*.pasta_prefixo' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z]+$/'],
            'areas.*.pasta_nome' => ['nullable', 'string', 'max:120', 'required_with:areas.*.pasta_prefixo'],
        ], [
            'areas.*.pasta_prefixo.regex' => 'O prefixo tem só letras, sem números (ex.: CR).',
            'areas.*.pasta_nome.required_with' => 'Informe o nome da pasta da área (ex.: CR - CRIMINAL).',
        ]);

        // Várias áreas podem dividir a mesma pasta (ex.: todas em "N - NOVOS", com prefixo N),
        // mas cada prefixo fica numa pasta só, e cada pasta tem um prefixo só.
        $pares = collect($dados['areas'] ?? [])
            ->filter(fn (array $area): bool => filled($area['pasta_prefixo'] ?? null))
            ->map(fn (array $area): array => [mb_strtoupper($area['pasta_prefixo']), mb_strtolower(trim((string) $area['pasta_nome']))]);

        foreach (['prefixo' => 0, 'pasta' => 1] as $nome => $lado) {
            $outro = 1 - $lado;

            if ($pares->groupBy(fn (array $par): string => $par[$lado])->contains(fn ($grupo): bool => $grupo->pluck($outro)->unique()->count() > 1)) {
                throw ValidationException::withMessages(['areas' => $nome === 'prefixo'
                    ? 'O mesmo prefixo precisa ir para a mesma pasta.'
                    : 'A mesma pasta precisa ter o mesmo prefixo nas áreas que a dividem.']);
            }
        }

        foreach ($dados['areas'] ?? [] as $id => $area) {
            Area::query()->whereKey((int) $id)->update([
                'pasta_prefixo' => filled($area['pasta_prefixo'] ?? null) ? mb_strtoupper($area['pasta_prefixo']) : null,
                'pasta_nome' => filled($area['pasta_nome'] ?? null) ? trim($area['pasta_nome']) : null,
            ]);
        }

        return redirect()->route('configuracoes.onedrive.index')->with('status', 'Pastas das áreas atualizadas.');
    }

    /**
     * Próximo número de cada prefixo (ex.: N313, CR036). O sistema usa sempre
     * o maior entre este número e o que já existe na pasta, sem repetir.
     */
    public function sequencias(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'proximos' => ['array'],
            'proximos.*' => ['nullable', 'integer', 'min:1', 'max:99999'],
        ], ['proximos.*.integer' => 'O próximo número precisa ser um número inteiro.']);

        foreach ($dados['proximos'] ?? [] as $prefixo => $proximo) {
            if ($proximo === null || preg_match('/^[A-Z]+$/', (string) $prefixo) !== 1) {
                continue;
            }

            DB::table('sequencias_pasta')->updateOrInsert(['prefixo' => $prefixo], ['ultimo' => (int) $proximo - 1, 'updated_at' => now(), 'created_at' => now()]);
        }

        return redirect()->route('configuracoes.onedrive.index')->with('status', 'Próximos números atualizados.');
    }

    /**
     * Vínculo dos clientes antigos às pastas existentes: por enquanto, só a
     * conferência. Vincular de fato vem depois da importação do sistema antigo
     * (decisão do administrador, 31/10/2026).
     */
    public function vincular(Request $request, PastasOneDrive $pastas): View
    {
        $termo = trim((string) $request->query('q'));
        $clientes = Contato::query()
            ->where('perfil', PerfilContato::Cliente)
            ->whereNotIn('id', PastaOneDrive::query()->where('referencia_type', 'contato')->where('tipo', PastaOneDrive::PRINCIPAL)->select('referencia_id'))
            ->when(mb_strlen($termo) >= 2, fn ($consulta) => $consulta->pesquisar($termo))
            ->orderBy('nome')
            ->paginate(25)
            ->withQueryString();

        $existentes = [];
        $erro = null;

        if ($pastas->pronto()) {
            try {
                $existentes = $pastas->pastasDeClientesExistentes();
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        $vinculadas = PastaOneDrive::query()->pluck('item_id')->flip();
        $livres = array_values(array_filter($existentes, fn (array $pasta): bool => ! $vinculadas->has($pasta['id'])));

        // Sugestão: mesmo código de pasta ou o nome do cliente dentro do nome da pasta.
        $sugestoes = $clientes->getCollection()->mapWithKeys(function (Contato $cliente) use ($livres): array {
            $nome = NormalizadorBusca::normalizar($cliente->nome);

            return [$cliente->id => array_values(array_filter($livres, fn (array $pasta): bool => ($cliente->codigo_pasta && str_starts_with(mb_strtoupper($pasta['nome']), mb_strtoupper($cliente->codigo_pasta).' '))
                || str_contains((string) NormalizadorBusca::normalizar($pasta['nome']), (string) $nome)))];
        });

        return view('configuracoes.onedrive-vincular', [
            'clientes' => $clientes,
            'sugestoes' => $sugestoes,
            'totalPastas' => count($existentes),
            'pastasLivres' => count($livres),
            'pronto' => $pastas->pronto(),
            'erro' => $erro,
            'termo' => $termo,
        ]);
    }

    public function desconectar(): RedirectResponse
    {
        ConexaoOneDrive::atual()?->update(['access_token' => null, 'refresh_token' => null, 'expira_em' => null]);

        return redirect()->route('configuracoes.onedrive.index')->with('status', 'OneDrive desconectado. Os vínculos com as pastas ficam guardados para quando conectar de novo.');
    }
}
