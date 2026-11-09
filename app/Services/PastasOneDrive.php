<?php

namespace App\Services;

use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Qualificacao;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pastas do cliente e do processo no OneDrive (especificação 8.3; D-18,
 * D-58, D-71; D58):
 *
 * raiz / PROCESSOS / "CR - CRIMINAL" / "CR001 - NOME DO CLIENTE" / Documentos, Financeiro
 * e, dentro do cliente, "CR001.1 - número do processo" / Documentos.
 *
 * A numeração por prefixo fica em sequencias_pasta, com trava: dois
 * cadastros ao mesmo tempo não recebem o mesmo número. Pasta que já existe
 * com o mesmo nome é reaproveitada, nunca duplicada.
 */
class PastasOneDrive
{
    public const PASTA_PROCESSOS = 'PROCESSOS';

    public function __construct(private OneDrive $onedrive) {}

    /**
     * Conectado, com a raiz escolhida.
     */
    public function pronto(): bool
    {
        return $this->onedrive->configurado() && (bool) ConexaoOneDrive::atual()?->pronta();
    }

    public function pastaDe(Model $registro, string $tipo = PastaOneDrive::PRINCIPAL): ?PastaOneDrive
    {
        return PastaOneDrive::query()
            ->where('referencia_type', $registro->getMorphClass())
            ->where('referencia_id', $registro->getKey())
            ->where('tipo', $tipo)
            ->latest('id')
            ->first();
    }

    /**
     * Pasta do cliente, criada na área escolhida. Prospect não gera pasta: só cliente.
     */
    public function pastaDoCliente(Contato $contato, Area $area, ?int $autorId = null): PastaOneDrive
    {
        if (($existente = $this->pastaDe($contato)) !== null) {
            return $existente;
        }

        $pastaDaArea = $this->pastaDaArea($area);
        // Parte do maior número que já existe na pasta da área (pastas antigas, ex.: N153 → N154).
        $codigo = filled($contato->codigo_pasta)
            ? $contato->codigo_pasta
            : $this->proximoNumero($area->pasta_prefixo, $this->maiorNumero($pastaDaArea['id'], '/^'.preg_quote($area->pasta_prefixo, '/').'(\d+)/iu'));
        // Grava o código antes de criar a pasta: se algo falhar depois, a nova tentativa usa o mesmo código.
        $contato->forceFill(['codigo_pasta' => $codigo])->saveQuietly();
        $principal = $this->garantirPastaDoCodigo($pastaDaArea['id'], $codigo, self::nomeDePasta($codigo.' - '.mb_strtoupper($contato->nome)));

        return DB::transaction(function () use ($contato, $principal, $codigo, $autorId): PastaOneDrive {
            $contato->forceFill(['codigo_pasta' => $codigo])->saveQuietly();

            $pasta = $this->gravar($contato, PastaOneDrive::PRINCIPAL, $principal, $autorId);
            $this->garantirSubpastasDoCliente($contato, $principal, $autorId);

            return $pasta;
        });
    }

    /**
     * Pasta do processo dentro da pasta do cliente principal (D-18, D-58).
     */
    public function pastaDoProcesso(Processo $processo, ?int $autorId = null): PastaOneDrive
    {
        if (($existente = $this->pastaDe($processo)) !== null) {
            return $existente;
        }

        $cliente = $this->clienteDoProcesso($processo) ?? throw new OneDriveException('O processo não tem cliente para receber a pasta.');
        $area = $processo->area ?? throw new OneDriveException('O processo não tem área.');
        $pastaDoCliente = $this->pastaDoCliente($cliente, $area, $autorId);
        $codigoCliente = (string) $cliente->fresh()->codigo_pasta;

        $codigo = filled($processo->codigo_pasta)
            ? $processo->codigo_pasta
            : $codigoCliente.'.'.$this->proximoNumero($codigoCliente, $this->maiorNumero($pastaDoCliente->item_id, '/^'.preg_quote($codigoCliente, '/').'\.(\d+)/iu'));
        $rotulo = $processo->numeroCnjFormatado() ?? Str::limit((string) $processo->objeto, 60, '');
        // Grava o código antes de criar a pasta: nova tentativa não cria outra pasta com o mesmo código.
        $processo->forceFill(['codigo_pasta' => $codigo])->saveQuietly();
        $principal = $this->garantirPastaDoCodigo($pastaDoCliente->item_id, $codigo, self::nomeDePasta(trim($codigo.' - '.$rotulo, ' -')));

        return DB::transaction(function () use ($processo, $principal, $codigo, $autorId): PastaOneDrive {
            $processo->forceFill(['codigo_pasta' => $codigo])->saveQuietly();

            $pasta = $this->gravar($processo, PastaOneDrive::PRINCIPAL, $principal, $autorId);
            $this->gravar($processo, PastaOneDrive::DOCUMENTOS, $this->onedrive->garantirPasta($principal['id'], 'Documentos'), $autorId);

            return $pasta;
        });
    }

    /**
     * Todas as pastas de um cliente ou processo: a atual (principal) primeiro,
     * depois as anteriores (o cliente que passou por R019, D185, DFF049 e N137).
     *
     * @return Collection<int, PastaOneDrive>
     */
    public function pastasDe(Model $registro): Collection
    {
        return PastaOneDrive::query()
            ->where('referencia_type', $registro->getMorphClass())
            ->where('referencia_id', $registro->getKey())
            ->whereIn('tipo', [PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR])
            ->orderByRaw('case when tipo = ? then 0 else 1 end', [PastaOneDrive::PRINCIPAL])
            ->orderByDesc('nome')
            ->get();
    }

    /**
     * Associa uma pasta que já existe no OneDrive (dentro da raiz). Como atual,
     * a atual de antes vira anterior e o código da pasta passa a ser o dela.
     * Nada é criado nem movido no OneDrive.
     */
    public function associar(Model $registro, string $itemId, bool $atual, ?int $autorId = null): PastaOneDrive
    {

        // Uma pasta pode estar ligada a mais de um cliente. Só não duplica o vínculo do mesmo registro.
        $existente = PastaOneDrive::query()
            ->where('referencia_type', $registro->getMorphClass())
            ->where('referencia_id', $registro->getKey())
            ->where('item_id', $itemId)
            ->first();

        $item = $this->onedrive->dados($itemId);

        if (! isset($item['folder']) || ! $this->onedrive->dentroDaRaiz($itemId)) {
            throw new OneDriveException('Escolha uma pasta dentro da pasta raiz do escritório.');
        }

        return DB::transaction(function () use ($registro, $item, $atual, $autorId, $existente): PastaOneDrive {
            $pasta = $existente ?? $this->gravar($registro, $atual ? PastaOneDrive::PRINCIPAL : PastaOneDrive::ANTERIOR, $item, $autorId);

            return $atual ? $this->tornarAtual($pasta) : $pasta;
        });
    }

    /**
     * A pasta passa a ser a atual: recebe os envios e as pastas novas.
     */
    public function tornarAtual(PastaOneDrive $pasta): PastaOneDrive
    {
        return DB::transaction(function () use ($pasta): PastaOneDrive {
            PastaOneDrive::query()
                ->where('referencia_type', $pasta->referencia_type)
                ->where('referencia_id', $pasta->referencia_id)
                ->where('tipo', PastaOneDrive::PRINCIPAL)
                ->whereKeyNot($pasta->id)
                ->get()
                ->each(fn (PastaOneDrive $antiga) => $antiga->update(['tipo' => PastaOneDrive::ANTERIOR]));

            $pasta->update(['tipo' => PastaOneDrive::PRINCIPAL]);
            $registro = $pasta->referencia;

            if ($registro !== null && preg_match('/^([A-Z]+\d+(?:\.\d+)*)/u', mb_strtoupper($pasta->nome), $codigo) === 1) {
                $registro->forceFill(['codigo_pasta' => $codigo[1]])->saveQuietly();
            }

            return $pasta;
        });
    }

    /**
     * Desfaz a associação no Holocron. A pasta continua no OneDrive.
     */
    public function desassociar(PastaOneDrive $pasta): void
    {
        $pasta->motivo_exclusao = 'Pasta desassociada (continua no OneDrive).';
        $pasta->delete();
    }

    /**
     * Cliente antigo (Astrea): liga a uma pasta que já existe, sem criar nada
     * além das subpastas que faltarem.
     */
    public function vincularPastaExistente(Contato $contato, string $itemId, ?int $autorId = null): PastaOneDrive
    {
        if ($this->pastaDe($contato) !== null) {
            throw new OneDriveException('Este cliente já tem pasta vinculada.');
        }

        if (PastaOneDrive::query()->where('item_id', $itemId)->exists()) {
            throw new OneDriveException('Esta pasta já está vinculada a outro registro.');
        }

        $item = $this->onedrive->dados($itemId);

        if (! isset($item['folder']) || ! $this->onedrive->dentroDe($itemId, $this->pastaProcessos()['id'])) {
            throw new OneDriveException('Escolha uma pasta de cliente dentro de PROCESSOS.');
        }

        return DB::transaction(function () use ($contato, $item, $autorId): PastaOneDrive {
            if (preg_match('/^([A-Z]+\d+)\b/u', mb_strtoupper($item['name']), $codigo) === 1 && blank($contato->codigo_pasta)) {
                $contato->forceFill(['codigo_pasta' => $codigo[1]])->saveQuietly();
            }

            $pasta = $this->gravar($contato, PastaOneDrive::PRINCIPAL, $item, $autorId);
            $this->garantirSubpastasDoCliente($contato, $item, $autorId);

            return $pasta;
        });
    }

    /**
     * Vínculo automático: se o cliente tem código (ex.: N290) e existe no OneDrive uma pasta com esse código,
     * ela vira a pasta atual do cliente. Se a pasta cadastrada não existe mais no OneDrive, ela deixa de ser
     * a atual (fica como anterior, sem apagar nada). Não cria pasta nova.
     */
    public function vincularAutomatico(Contato $contato, ?int $autorId = null): ?PastaOneDrive
    {
        $codigo = mb_strtoupper(trim((string) $contato->codigo_pasta));

        if ($codigo === '') {
            return null;
        }

        $atual = $this->pastaDe($contato);

        if ($atual !== null && $this->existeNoOneDrive($atual->item_id)) {
            return null;
        }

        $candidatas = $this->pastasComCodigo()[$codigo] ?? [];

        if ($candidatas === []) {
            return null;
        }

        $escolhida = $candidatas[0];

        if (PastaOneDrive::query()->where('item_id', $escolhida['id'])->where('referencia_type', $contato->getMorphClass())->where('referencia_id', $contato->getKey())->exists()) {
            $existente = PastaOneDrive::query()->where('item_id', $escolhida['id'])->where('referencia_type', $contato->getMorphClass())->where('referencia_id', $contato->getKey())->first();
            if ($existente->tipo !== PastaOneDrive::PRINCIPAL) {
                PastaOneDrive::query()->where('referencia_type', $contato->getMorphClass())->where('referencia_id', $contato->getKey())->where('tipo', PastaOneDrive::PRINCIPAL)->update(['tipo' => PastaOneDrive::ANTERIOR]);
                $existente->update(['tipo' => PastaOneDrive::PRINCIPAL]);
            }

            return $existente->fresh();
        }

        return DB::transaction(function () use ($contato, $atual, $escolhida, $autorId): PastaOneDrive {
            if ($atual !== null) {
                PastaOneDrive::query()->whereKey($atual->id)->update(['tipo' => PastaOneDrive::ANTERIOR]);
            }

            $item = $this->onedrive->dados($escolhida['id']);
            $pasta = $this->gravar($contato, PastaOneDrive::PRINCIPAL, $item, $autorId);
            $this->garantirSubpastasDoCliente($contato, $item, $autorId);

            return $pasta;
        });
    }

    /**
     * Diagnóstico sem gravar: 'ok' (já tem pasta válida), 'associar' (há pasta com o código),
     * 'sem_pasta' (não há pasta com o código no OneDrive).
     */
    public function situacaoAssociacao(Contato $contato): string
    {
        $codigo = mb_strtoupper(trim((string) $contato->codigo_pasta));
        $atual = $this->pastaDe($contato);

        if ($atual !== null && $this->existeNoOneDrive($atual->item_id)) {
            return 'ok';
        }

        return ($this->pastasComCodigo()[$codigo] ?? []) === [] ? 'sem_pasta' : 'associar';
    }

    /**
     * Varre todos os clientes com código de pasta. Com $aplicar, associa os que precisam.
     * Nunca apaga cadastros. Usado pelo comando arquivos:associar-pastas e pela importação do Astrea.
     *
     * @return array{contagem: array{ok: int, associar: int, sem_pasta: int, erro: int}, linhas: list<array{0: string, 1: string, 2: string}>}
     */
    public function vincularTodosPorCodigo(bool $aplicar): array
    {
        $contagem = ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0];
        $linhas = [];

        Contato::query()->whereNotNull('codigo_pasta')->where('codigo_pasta', '!=', '')->orderBy('id')->chunkById(200, function ($contatos) use ($aplicar, &$contagem, &$linhas): void {
            foreach ($contatos as $contato) {
                try {
                    $situacao = $this->situacaoAssociacao($contato);

                    if ($situacao === 'associar' && $aplicar) {
                        $this->vincularAutomatico($contato);
                        $situacao = 'associada';
                    }

                    $contagem[$situacao === 'associada' ? 'associar' : $situacao]++;
                    $linhas[] = [$contato->codigo_pasta, $contato->nome, $situacao];
                } catch (\Throwable $erro) {
                    $contagem['erro']++;
                    $linhas[] = [$contato->codigo_pasta, $contato->nome, 'erro: '.mb_substr($erro->getMessage(), 0, 60)];
                }
            }
        });

        return ['contagem' => $contagem, 'linhas' => $linhas];
    }

    private function existeNoOneDrive(string $itemId): bool
    {
        try {
            $this->onedrive->dados($itemId);

            return true;
        } catch (OneDriveException) {
            return false;
        }
    }

    /**
     * Pastas de cliente que já existem nas áreas, para o vínculo dos antigos.
     *
     * @return list<array{id: string, nome: string, area: string}>
     */
    /**
     * Pastas com código (N137, D185, DFF049, R019…) em qualquer lugar até três
     * níveis abaixo da raiz (ex.: PROCESSOS › N - NOVOS › N137 - NOME, ou
     * D - DJURIC & DJURIC › D185 - NOME). Só desce nas pastas sem código.
     * Guardado por 10 minutos.
     *
     * @return array<string, list<array{id: string, nome: string, onde: string}>> código => pastas
     */
    public function pastasComCodigo(bool $renovar = false): array
    {
        $raiz = (string) ConexaoOneDrive::atual()?->raiz_item_id;
        $chave = 'onedrive.pastas-com-codigo.'.$raiz;

        if ($renovar) {
            cache()->forget($chave);
        }

        return cache()->remember($chave, now()->addMinutes(10), function () use ($raiz): array {
            $porCodigo = [];
            $fila = [[$raiz, '', 0]];

            while ($fila !== []) {
                [$pastaId, $onde, $nivel] = array_shift($fila);

                foreach ($this->onedrive->filhos($pastaId) as $item) {
                    if (! isset($item['folder'])) {
                        continue;
                    }

                    if (preg_match('/^([A-Z]+\d+(?:\.\d+)*)(?!\d)/u', mb_strtoupper(trim($item['name'])), $codigo) === 1) {
                        $porCodigo[$codigo[1]][] = ['id' => $item['id'], 'nome' => $item['name'], 'onde' => $onde];
                    } elseif ($nivel < 2) {
                        $fila[] = [$item['id'], trim($onde.' › '.$item['name'], ' ›'), $nivel + 1];
                    }
                }
            }

            return $porCodigo;
        });
    }

    public function pastasDeClientesExistentes(): array
    {
        $pastas = [];

        foreach (Area::query()->whereNotNull('pasta_nome')->orderBy('nome')->get() as $area) {
            $daArea = $this->onedrive->filhoPorNome($this->pastaProcessos()['id'], $area->pasta_nome);

            foreach ($daArea ? $this->onedrive->filhos($daArea['id']) : [] as $item) {
                if (isset($item['folder'])) {
                    $pastas[] = ['id' => $item['id'], 'nome' => $item['name'], 'area' => $area->nome];
                }
            }
        }

        return $pastas;
    }

    /**
     * @return array<string, mixed>
     */
    public function pastaProcessos(): array
    {
        return $this->onedrive->garantirPasta($this->onedrive->conexao()->raiz_item_id, self::PASTA_PROCESSOS);
    }

    /**
     * Sem barras e sem os caracteres que o OneDrive não aceita.
     */
    /**
     * Pasta filha que já começa com o código ("CR001 - ..."), ou a criação com o nome dado.
     * Evita duplicar a pasta quando uma tentativa anterior criou a pasta e falhou depois.
     *
     * @return array<string, mixed>
     */
    private function garantirPastaDoCodigo(string $paiId, string $codigo, string $nome): array
    {
        $codigoMaiusculo = mb_strtoupper($codigo);

        foreach ($this->onedrive->filhos($paiId) as $filha) {
            $nomeFilha = mb_strtoupper((string) ($filha['name'] ?? ''));

            if (isset($filha['folder']) && ($nomeFilha === $codigoMaiusculo || str_starts_with($nomeFilha, $codigoMaiusculo.' - '))) {
                return $filha;
            }
        }

        return $this->onedrive->garantirPasta($paiId, $nome);
    }

    public static function nomeDePasta(string $nome): string
    {
        return Str::limit(trim((string) preg_replace('/\s+/', ' ', str_replace(['"', '*', ':', '<', '>', '?', '/', '\\', '|', '#', '%'], ' ', $nome)), ' .'), 200, '');
    }

    /**
     * @return array<string, mixed>
     */
    private function pastaDaArea(Area $area): array
    {
        if (blank($area->pasta_prefixo) || blank($area->pasta_nome)) {
            throw new OneDriveException("A área {$area->nome} ainda não tem prefixo e pasta. O administrador define em Configurações › Integrações › OneDrive.");
        }

        return $this->onedrive->garantirPasta($this->pastaProcessos()['id'], $area->pasta_nome);
    }

    /**
     * Próximo número do prefixo: "CR" → "CR001"; do cliente "CR001" → "1", "2"...
     */
    private function proximoNumero(string $prefixo, int $maiorExistente = 0): string
    {
        return DB::transaction(function () use ($prefixo, $maiorExistente): string {
            DB::table('sequencias_pasta')->insertOrIgnore(['prefixo' => $prefixo, 'ultimo' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $linha = DB::table('sequencias_pasta')->where('prefixo', $prefixo)->lockForUpdate()->first();
            $numero = max((int) $linha->ultimo, $maiorExistente) + 1;
            DB::table('sequencias_pasta')->where('id', $linha->id)->update(['ultimo' => $numero, 'updated_at' => now()]);

            // Prefixo de área leva o número com 3 dígitos (CR001); o do cliente, só o número (CR001.1).
            return preg_match('/\d$/', $prefixo) === 1 ? (string) $numero : $prefixo.str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Maior número já usado nos nomes das pastas filhas (ex.: "N153 - FULANO" → 153).
     */
    private function maiorNumero(string $pastaId, string $padrao): int
    {
        $maior = 0;

        foreach ($this->onedrive->filhos($pastaId) as $item) {
            if (isset($item['folder']) && preg_match($padrao, (string) $item['name'], $partes) === 1) {
                $maior = max($maior, (int) $partes[1]);
            }
        }

        return $maior;
    }

    public function clienteDoProcesso(Processo $processo): ?Contato
    {
        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();

        return $processo->contatos()->wherePivotIn('qualificacao_id', $clientes)->orderByDesc('processo_contato.principal')->first();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    /**
     * A pasta principal fica dentro da pasta de uma área. Só áreas com a opção ligada criam subpastas.
     */
    private function areaCriaPastasDocumentos(string $pastaPrincipalId): bool
    {
        $pai = $this->onedrive->dados($pastaPrincipalId)['parentReference']['id'] ?? null;

        if ($pai === null) {
            return false;
        }

        $nomePasta = mb_strtolower(trim((string) ($this->onedrive->dados($pai)['name'] ?? '')));

        return Area::query()
            ->where('cria_pastas_documentos', true)
            ->whereRaw('LOWER(pasta_nome) = ?', [$nomePasta])
            ->exists();
    }

    /**
     * Subpastas do cliente dentro da pasta principal: Documentos, Financeiro, Contratos e Tarefas.
     * Pode rodar mais de uma vez: só cria o que ainda falta.
     *
     * @param  array{id: string}  $principal
     */
    public function garantirSubpastasDoCliente(Contato $contato, array $principal, ?int $autorId = null): void
    {
        // Só áreas marcadas criam as pastas de documentos (regra da área, pedido de 10/11/2026).
        if (! $this->areaCriaPastasDocumentos($principal['id'])) {
            return;
        }

        $subpastas = [
            'Documentos' => PastaOneDrive::DOCUMENTOS,
            'Financeiro' => PastaOneDrive::FINANCEIRO,
            'Contratos' => PastaOneDrive::CONTRATOS,
            'Tarefas' => PastaOneDrive::TAREFAS,
        ];

        foreach ($subpastas as $nome => $tipo) {
            $existe = PastaOneDrive::query()
                ->where('referencia_type', $contato->getMorphClass())
                ->where('referencia_id', $contato->getKey())
                ->where('tipo', $tipo)
                ->exists();

            if (! $existe) {
                // Confere no OneDrive antes de criar: se a pasta já existe lá, só vincula; não cria duplicada.
                $item = $this->onedrive->filhoPorNome($principal['id'], $nome) ?? $this->onedrive->garantirPasta($principal['id'], $nome);
                $this->gravar($contato, $tipo, $item, $autorId);
            }
        }
    }

    private function gravar(Model $registro, string $tipo, array $item, ?int $autorId): PastaOneDrive
    {
        return PastaOneDrive::create([
            'referencia_type' => $registro->getMorphClass(),
            'referencia_id' => $registro->getKey(),
            'tipo' => $tipo,
            'drive_id' => $this->onedrive->conexao()->drive_id,
            'item_id' => $item['id'],
            'nome' => $item['name'],
            'web_url' => $item['webUrl'] ?? null,
            'criado_por' => $autorId,
        ]);
    }
}
