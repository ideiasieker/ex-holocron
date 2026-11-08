<?php

namespace App\Services;

use App\Exceptions\OneDriveException;
use App\Models\ConexaoOneDrive;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Microsoft Graph para o OneDrive do escritório (D02; especificação 8.2).
 *
 * Login delegado pela conta do escritório (OAuth com código), tokens
 * criptografados em conexoes_onedrive e renovados sozinhos. Os arquivos
 * nunca passam pelo servidor: o envio vai do navegador direto ao OneDrive
 * por uma sessão de upload, e o download abre o endereço do próprio OneDrive.
 */
class OneDrive
{
    private const GRAPH = 'https://graph.microsoft.com/v1.0';

    public function configurado(): bool
    {
        return filled(config('services.microsoft.client_id')) && filled(config('services.microsoft.client_secret'));
    }

    public function urlDeAutorizacao(string $estado): string
    {
        return $this->login('authorize').'?'.http_build_query([
            'client_id' => config('services.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri' => route('configuracoes.onedrive.retorno'),
            'response_mode' => 'query',
            'scope' => config('services.microsoft.escopos'),
            'state' => $estado,
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Troca o código do login pelos tokens e grava a conta e o drive.
     */
    public function conectar(string $codigo, User $autor): ConexaoOneDrive
    {
        $tokens = $this->pedirTokens(['grant_type' => 'authorization_code', 'code' => $codigo, 'redirect_uri' => route('configuracoes.onedrive.retorno')]);

        $requisicao = Http::withToken($tokens['access_token'])->acceptJson()->timeout(20);
        $eu = $this->verificar($requisicao->get(self::GRAPH.'/me', ['$select' => 'displayName,mail,userPrincipalName']));
        $drive = $this->verificar($requisicao->get(self::GRAPH.'/me/drive', ['$select' => 'id']));

        $conexao = ConexaoOneDrive::atual() ?? new ConexaoOneDrive;
        $trocouDeConta = $conexao->exists && $conexao->drive_id !== $drive['id'];

        $conexao->fill([
            'conta_email' => $eu['mail'] ?? $eu['userPrincipalName'] ?? null,
            'conta_nome' => $eu['displayName'] ?? null,
            'drive_id' => $drive['id'],
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $conexao->refresh_token,
            'expira_em' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'conectado_por' => $autor->id,
            'conectado_em' => now(),
            'ultimo_erro' => null,
        ]);

        // Outra conta: a raiz anterior não vale mais e precisa ser escolhida de novo.
        if ($trocouDeConta) {
            $conexao->fill(['raiz_item_id' => null, 'raiz_caminho' => null]);
        }

        $conexao->save();

        return $conexao;
    }

    /**
     * Pastas e arquivos dentro de uma pasta (até 1.000 itens).
     *
     * @return list<array<string, mixed>>
     */
    public function filhos(string $itemId): array
    {
        $itens = [];
        $vistos = [];
        $url = $this->item($itemId, '/children');
        $parametros = ['$select' => 'id,name,folder,file,size,createdDateTime,lastModifiedDateTime,webUrl', '$top' => 200, '$orderby' => 'name'];

        for ($pagina = 0; $pagina < 5 && $url !== null; $pagina++) {
            // Na primeira página passamos os parâmetros; no próximo link (que já traz o skiptoken) não passamos nada,
            // senão o cliente HTTP apaga a query do link e o Graph devolve a primeira página de novo.
            $resposta = $this->verificar($parametros === []
                ? $this->graph()->get($url)
                : $this->graph()->get($url, $parametros));
            $novosNaPagina = 0;

            // Cada item entra uma vez só (pelo id). Página que não traz nada novo encerra a leitura.
            foreach ($resposta['value'] ?? [] as $item) {
                if (isset($vistos[$item['id']])) {
                    continue;
                }

                $vistos[$item['id']] = true;
                $itens[] = $item;
                $novosNaPagina++;
            }

            if ($novosNaPagina === 0) {
                break;
            }

            $url = $resposta['@odata.nextLink'] ?? null;
            $parametros = [];
        }

        return $itens;
    }

    /**
     * @return array<string, mixed>
     */
    public function dados(string $itemId): array
    {
        return $this->verificar($this->graph()->get($this->item($itemId), ['$select' => 'id,name,folder,file,size,webUrl,parentReference,lastModifiedDateTime']));
    }

    /**
     * Pasta filha pelo nome, ou null quando não existe.
     *
     * @return array<string, mixed>|null
     */
    public function filhoPorNome(string $paiId, string $nome): ?array
    {
        $resposta = $this->graph()->get($this->item($paiId, ':/'.rawurlencode($nome)), ['$select' => 'id,name,folder,webUrl']);

        return $resposta->status() === 404 ? null : $this->verificar($resposta);
    }

    /**
     * Cria a pasta; se já existe com o mesmo nome, devolve a existente (nunca duplica).
     *
     * @return array<string, mixed>
     */
    public function garantirPasta(string $paiId, string $nome): array
    {
        $existente = $this->filhoPorNome($paiId, $nome);

        if ($existente !== null) {
            return $existente;
        }

        $this->exigirGravacao();

        return $this->verificar($this->graph()->post($this->item($paiId, '/children'), [
            'name' => $nome,
            'folder' => new \stdClass,
            '@microsoft.graph.conflictBehavior' => 'fail',
        ]));
    }

    /**
     * Sessão de upload direto do navegador ao OneDrive. Arquivo com o mesmo
     * nome é sobrescrito, e o OneDrive guarda a versão anterior (ninguém
     * exclui pelo sistema, especificação 8.6).
     */
    public function sessaoDeUpload(string $pastaId, string $nomeArquivo): string
    {
        $this->exigirGravacao();

        $resposta = $this->verificar($this->graph()->post($this->item($pastaId, ':/'.rawurlencode($nomeArquivo).':/createUploadSession'), [
            'item' => ['@microsoft.graph.conflictBehavior' => 'replace'],
        ]));

        return $resposta['uploadUrl'];
    }

    /**
     * Endereço de pré-visualização para mostrar o arquivo dentro do Holocron
     * (PDF, Office, imagens), sem abrir o site do OneDrive.
     */
    public function preVisualizacao(string $itemId): string
    {
        $resposta = $this->verificar($this->graph()->post($this->item($itemId, '/preview'), new \stdClass));

        return $resposta['getUrl'] ?? throw new OneDriveException('Este arquivo não tem pré-visualização. Baixe para abrir.');
    }

    /**
     * Move para outra pasta. Com o mesmo nome lá, recusa: nada é sobrescrito nem apagado ao mover.
     *
     * @return array<string, mixed>
     */
    public function mover(string $itemId, string $novaPastaId): array
    {
        $this->exigirGravacao();

        return $this->verificar($this->graph()->patch($this->item($itemId), [
            'parentReference' => ['id' => $novaPastaId],
            '@microsoft.graph.conflictBehavior' => 'fail',
        ]));
    }

    /**
     * Copia para outra pasta. O OneDrive faz a cópia em segundo plano (resposta 202 com o endereço de acompanhamento).
     * Se já existir um item com o mesmo nome, o OneDrive cria a cópia com outro nome; nada é sobrescrito.
     *
     * @return array<string, mixed>
     */
    public function copiar(string $itemId, string $novaPastaId): array
    {
        $this->exigirGravacao();

        $resposta = $this->graph()->post($this->item($itemId, '/copy'), [
            'parentReference' => ['driveId' => $this->conexao()->drive_id, 'id' => $novaPastaId],
        ]);

        if ($resposta->status() === 202) {
            return ['monitor' => $resposta->header('Location')];
        }

        return $this->verificar($resposta);
    }

    /**
     * @return array<string, mixed>
     */
    public function renomear(string $itemId, string $nome): array
    {
        $this->exigirGravacao();

        return $this->verificar($this->graph()->patch($this->item($itemId), [
            'name' => $nome,
            '@microsoft.graph.conflictBehavior' => 'fail',
        ]));
    }

    /**
     * Link de compartilhamento: "view" (só visualizar) ou "edit" (visualizar e
     * editar), para qualquer pessoa com o link ("anonymous") ou só para quem é
     * do escritório ("organization").
     */
    public function criarLink(string $itemId, string $tipo, string $escopo): string
    {
        $this->exigirGravacao();

        $resposta = $this->verificar($this->graph()->post($this->item($itemId, '/createLink'), ['type' => $tipo, 'scope' => $escopo]));

        return $resposta['link']['webUrl'] ?? throw new OneDriveException('O OneDrive não devolveu o link.');
    }

    /**
     * Compartilha com pessoas específicas pelo e-mail; o OneDrive envia o convite.
     *
     * @param  list<string>  $emails
     */
    public function convidar(string $itemId, array $emails, string $papel, ?string $mensagem = null): void
    {
        $this->exigirGravacao();

        $this->verificar($this->graph()->post($this->item($itemId, '/invite'), array_filter([
            'recipients' => array_map(fn (string $email): array => ['email' => $email], $emails),
            'roles' => [$papel],
            'requireSignIn' => true,
            'sendInvitation' => true,
            'message' => $mensagem,
        ], fn ($valor): bool => $valor !== null)));
    }

    /**
     * Espaço usado e total da conta do OneDrive (bytes), ou null quando o Graph não informa a cota.
     *
     * @return array{usado: int, total: int}|null
     */
    public function armazenamento(): ?array
    {
        $cota = $this->verificar($this->graph()->get(self::GRAPH.'/me/drive', ['$select' => 'quota']))['quota'] ?? null;

        if (! is_array($cota) || ! isset($cota['total'])) {
            return null;
        }

        return ['usado' => (int) ($cota['used'] ?? 0), 'total' => (int) $cota['total']];
    }

    /**
     * Resumo de compartilhamento de vários itens, em lotes de 20 pelo $batch do Graph.
     *
     * @param  list<string>  $itemIds
     * @return array<string, array{links: int, pessoas: int}> só os itens que o Graph respondeu
     */
    public function compartilhamentoEmLote(array $itemIds): array
    {
        $resumos = [];
        $drive = rawurlencode($this->conexao()->drive_id);

        foreach (array_chunk(array_values(array_unique($itemIds)), 20) as $lote) {
            $pedidos = [];

            foreach ($lote as $posicao => $itemId) {
                $pedidos[] = ['id' => (string) $posicao, 'method' => 'GET', 'url' => '/drives/'.$drive.'/items/'.rawurlencode($itemId).'/permissions'];
            }

            $respostas = $this->verificar($this->graph()->post(self::GRAPH.'/$batch', ['requests' => $pedidos]))['responses'] ?? [];

            foreach ($respostas as $resposta) {
                if (($resposta['status'] ?? 0) !== 200) {
                    continue;
                }

                $permissoes = array_values(array_filter($resposta['body']['value'] ?? [], fn (array $permissao): bool => ! in_array('owner', $permissao['roles'] ?? [], true) && ! isset($permissao['inheritedFrom'])));
                $links = count(array_filter($permissoes, fn (array $permissao): bool => isset($permissao['link'])));

                $resumos[$lote[(int) $resposta['id']]] = ['links' => $links, 'pessoas' => count($permissoes) - $links];
            }
        }

        return $resumos;
    }

    /**
     * Quem tem acesso ao item (links e pessoas), menos o dono.
     *
     * @return list<array<string, mixed>>
     */
    public function compartilhamentos(string $itemId): array
    {
        $permissoes = $this->verificar($this->graph()->get($this->item($itemId, '/permissions')))['value'] ?? [];

        return array_values(array_filter($permissoes, fn (array $permissao): bool => ! in_array('owner', $permissao['roles'] ?? [], true) && ! isset($permissao['inheritedFrom'])));
    }

    /**
     * Desativa um link ou um convite: só corta o acesso, não apaga o arquivo.
     */
    public function desativarCompartilhamento(string $itemId, string $permissaoId): void
    {
        $this->exigirGravacao();

        $this->verificar($this->graph()->delete($this->item($itemId, '/permissions/'.rawurlencode($permissaoId))));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function versoes(string $itemId): array
    {
        return $this->verificar($this->graph()->get($this->item($itemId, '/versions')))['value'] ?? [];
    }

    public function urlDeDownload(string $itemId): string
    {
        $dados = $this->verificar($this->graph()->get($this->item($itemId), ['$select' => 'id,@microsoft.graph.downloadUrl']));

        return $dados['@microsoft.graph.downloadUrl'] ?? throw new OneDriveException('Este item não tem download (é uma pasta?).');
    }

    /**
     * O item está dentro da pasta raiz? Sobe pelos pais até a raiz (no máximo 30 níveis).
     */
    public function dentroDaRaiz(string $itemId): bool
    {
        return $this->dentroDe($itemId, (string) $this->conexao()->raiz_item_id);
    }

    /**
     * O item é a pasta indicada ou está dentro dela?
     */
    /**
     * Busca arquivos pelo nome dentro de uma pasta (e subpastas).
     *
     * @return list<array<string, mixed>>
     */
    public function buscar(string $pastaId, string $termo): array
    {
        $resposta = $this->verificar($this->graph()->get(
            $this->item($pastaId, "/search(q='".str_replace("'", "''", $termo)."')"),
            ['$select' => 'id,name,file,folder,size,createdDateTime,lastModifiedDateTime,webUrl,parentReference', '$top' => 200],
        ));

        return array_values(array_filter($resposta['value'] ?? [], fn (array $item): bool => isset($item['file'])));
    }

    /**
     * Caminho da pasta base até o item (base primeiro, item por último), ou
     * null quando o item não está dentro da base.
     *
     * @return list<array{id: string, name: string}>|null
     */
    public function caminho(string $itemId, string $baseId): ?array
    {
        $caminho = [];
        $atual = $itemId;

        for ($nivel = 0; $nivel < 30; $nivel++) {
            if ($atual === $baseId) {
                // Chegou na base: o nome vem de quem chama (ex.: raiz configurada).
                array_unshift($caminho, ['id' => $baseId, 'name' => '']);

                return $caminho;
            }

            try {
                $dados = $this->dados($atual);
            } catch (OneDriveException) {
                return null;
            }

            array_unshift($caminho, ['id' => (string) $dados['id'], 'name' => (string) ($dados['name'] ?? '')]);

            if ($atual === $baseId) {
                return $caminho;
            }

            $atual = $dados['parentReference']['id'] ?? null;

            if ($atual === null) {
                return null;
            }
        }

        return null;
    }

    public function dentroDe(string $itemId, string $pastaId): bool
    {
        $atual = $itemId;

        for ($nivel = 0; $nivel < 30; $nivel++) {
            if ($atual === $pastaId) {
                return true;
            }

            try {
                $pai = $this->dados($atual)['parentReference']['id'] ?? null;
            } catch (OneDriveException) {
                // Item que não existe ou não se alcança conta como fora da pasta.
                return false;
            }

            if ($pai === null) {
                return false;
            }

            $atual = $pai;
        }

        return false;
    }

    /**
     * Neste ambiente o OneDrive é só leitura (dev, D58)?
     */
    public function somenteLeitura(): bool
    {
        return (bool) config('services.microsoft.somente_leitura');
    }

    /**
     * Regra fixa: o Holocron nunca apaga nada no OneDrive (não existe chamada
     * de exclusão neste serviço); gravar é criar pasta ou sobrescrever arquivo.
     */
    private function exigirGravacao(): void
    {
        if ($this->somenteLeitura()) {
            throw new OneDriveException('Este ambiente só lê o OneDrive: criar pastas e enviar arquivos é feito em produção.');
        }
    }

    public function conexao(): ConexaoOneDrive
    {
        $conexao = ConexaoOneDrive::atual();

        if ($conexao === null || blank($conexao->refresh_token) || blank($conexao->drive_id)) {
            throw new OneDriveException('O OneDrive não está conectado. O administrador conecta em Configurações › Integrações › OneDrive.');
        }

        return $conexao;
    }

    /**
     * Conteúdo do arquivo (bytes), seguindo o redirecionamento do Graph.
     */
    public function baixar(string $itemId): string
    {
        $resposta = $this->graph()->get($this->item($itemId, '/content'));

        if ($resposta->failed()) {
            $this->verificar($resposta);
        }

        return $resposta->body();
    }

    /**
     * PDF do arquivo, convertido pelo próprio Microsoft (Word, Excel ou PowerPoint).
     */
    public function pdfDe(string $itemId): string
    {
        $resposta = $this->graph()->get($this->item($itemId, '/content?format=pdf'));

        if ($resposta->failed()) {
            $this->verificar($resposta);
        }

        return $resposta->body();
    }

    /**
     * Envia um arquivo pequeno (até 4 MB) para uma pasta; sobrescreve se já existir.
     *
     * @return array<string, mixed>
     */
    public function enviarArquivo(string $pastaId, string $nome, string $conteudo): array
    {
        $this->exigirGravacao();

        if (strlen($conteudo) > 4 * 1024 * 1024) {
            throw new OneDriveException('Arquivo grande demais para envio direto (limite de 4 MB).');
        }

        return $this->verificar($this->graph()
            ->withBody($conteudo, 'application/octet-stream')
            ->put($this->item($pastaId, ':/'.rawurlencode($nome).':/content?@microsoft.graph.conflictBehavior=replace')));
    }

    /**
     * Linhas de uma tabela do Excel (ListObject) como [index, values] (Graph workbook).
     *
     * @return list<array{index: int, valores: list<mixed>}>
     */
    public function linhasDaTabela(string $itemId, string $tabela): array
    {
        $resposta = $this->verificar($this->graph()->get($this->item($itemId, '/workbook/tables/'.rawurlencode($tabela).'/rows')));

        return collect($resposta['value'] ?? [])
            ->map(fn (array $linha): array => ['index' => (int) $linha['index'], 'valores' => $linha['values'][0] ?? []])
            ->values()
            ->all();
    }

    /**
     * Acrescenta uma linha ao fim da tabela do Excel. A linha vai como lista de valores na ordem das colunas.
     *
     * @param  list<mixed>  $valores
     * @return array<string, mixed>
     */
    public function inserirLinhaNaTabela(string $itemId, string $tabela, array $valores): array
    {
        $this->exigirGravacao();

        return $this->verificar($this->graph()->post($this->item($itemId, '/workbook/tables/'.rawurlencode($tabela).'/rows/add'), [
            'index' => null,
            'values' => [$valores],
        ]));
    }

    /**
     * Lê um intervalo de uma aba (ex.: "A2:D2"). Devolve a matriz de valores.
     *
     * @return list<list<mixed>>
     */
    public function lerIntervalo(string $itemId, string $aba, string $intervalo): array
    {
        $resposta = $this->verificar($this->graph()->get($this->intervalo($itemId, $aba, $intervalo)));

        return $resposta['values'] ?? [];
    }

    /**
     * Área usada de uma aba: a linha da planilha onde começa a matriz de valores (linhaInicial)
     * e os valores (valores). A linha real de valores[i] é linhaInicial + i.
     *
     * @return array{linhaInicial: int, valores: list<list<mixed>>}
     */
    public function valoresDaAba(string $itemId, string $aba): array
    {
        $resposta = $this->verificar($this->graph()->get($this->item($itemId, '/workbook/worksheets/'.rawurlencode($aba).'/usedRange(valuesOnly=true)')));
        preg_match('/!?[A-Z]+(\d+):/', (string) ($resposta['address'] ?? ''), $inicio);

        return ['linhaInicial' => (int) ($inicio[1] ?? 1), 'valores' => $resposta['values'] ?? []];
    }

    /**
     * Exclui um arquivo de teste. Só funciona no dev (ONEDRIVE_PERMITIR_EXCLUSAO_TESTE) e só
     * para arquivo cujo nome começa com HOLOCRON-TESTE-. Qualquer outro arquivo é recusado.
     */
    public function excluirArquivoDeTeste(string $itemId): void
    {
        if (! config('services.microsoft.permitir_exclusao_teste')) {
            throw new OneDriveException('Exclusão de arquivo de teste está desligada neste ambiente.');
        }

        $nome = (string) ($this->dados($itemId)['name'] ?? '');
        if (! str_starts_with($nome, 'HOLOCRON-TESTE-')) {
            throw new OneDriveException('Só é apagado arquivo de teste com nome HOLOCRON-TESTE-.');
        }

        $this->verificar($this->graph()->delete($this->item($itemId)));
    }

    /**
     * Grava valores num intervalo de uma aba. A matriz precisa ter o mesmo tamanho do intervalo.
     *
     * @param  list<list<mixed>>  $valores
     * @return array<string, mixed>
     */
    public function gravarIntervalo(string $itemId, string $aba, string $intervalo, array $valores): array
    {
        $this->exigirGravacao();

        return $this->verificar($this->graph()->patch($this->intervalo($itemId, $aba, $intervalo), ['values' => $valores]));
    }

    private function intervalo(string $itemId, string $aba, string $intervalo): string
    {
        return $this->item($itemId, '/workbook/worksheets/'.rawurlencode($aba)."/range(address='".rawurlencode($intervalo)."')");
    }

    private function graph(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(30)->retry(2, 500, throw: false);
    }

    private function item(string $itemId, string $sufixo = ''): string
    {
        return self::GRAPH.'/drives/'.rawurlencode($this->conexao()->drive_id).'/items/'.rawurlencode($itemId).$sufixo;
    }

    /**
     * Token válido, renovado quando falta menos de 2 minutos.
     */
    private function token(): string
    {
        $conexao = $this->conexao();

        if ($conexao->expira_em !== null && $conexao->expira_em->isAfter(now()->addMinutes(2)) && filled($conexao->access_token)) {
            return $conexao->access_token;
        }

        try {
            $tokens = $this->pedirTokens(['grant_type' => 'refresh_token', 'refresh_token' => $conexao->refresh_token]);
        } catch (OneDriveException $erro) {
            $conexao->update(['ultimo_erro' => $erro->getMessage()]);

            throw $erro;
        }

        $conexao->update([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $conexao->refresh_token,
            'expira_em' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'ultimo_erro' => null,
        ]);

        return $tokens['access_token'];
    }

    /**
     * @param  array<string, string>  $campos
     * @return array<string, mixed>
     */
    private function pedirTokens(array $campos): array
    {
        if (! $this->configurado()) {
            throw new OneDriveException('Faltam ONEDRIVE_CLIENT_ID e ONEDRIVE_CLIENT_SECRET no .env deste ambiente.');
        }

        $resposta = Http::asForm()->acceptJson()->timeout(20)->post($this->login('token'), [
            ...$campos,
            'client_id' => config('services.microsoft.client_id'),
            'client_secret' => config('services.microsoft.client_secret'),
            'scope' => config('services.microsoft.escopos'),
        ]);

        if ($resposta->failed()) {
            throw new OneDriveException('A Microsoft recusou o login: '.($resposta->json('error_description') ?? $resposta->status()).'. Conecte de novo.');
        }

        return $resposta->json();
    }

    private function login(string $acao): string
    {
        return 'https://login.microsoftonline.com/'.rawurlencode((string) config('services.microsoft.tenant')).'/oauth2/v2.0/'.$acao;
    }

    /**
     * @return array<string, mixed>
     */
    private function verificar(Response $resposta): array
    {
        if ($resposta->failed()) {
            $mensagem = $resposta->json('error.message') ?? 'erro '.$resposta->status();

            throw new OneDriveException(match ($resposta->status()) {
                401 => 'O acesso ao OneDrive expirou. O administrador precisa conectar de novo.',
                403 => 'A conta conectada não tem permissão nesta pasta do OneDrive.',
                404 => 'Pasta ou arquivo não encontrado no OneDrive. Pode ter sido movido ou apagado lá.',
                409 => 'Já existe um item com esse nome na pasta de destino.',
                default => "O OneDrive respondeu com erro: {$mensagem}",
            });
        }

        return $resposta->json() ?? [];
    }
}
