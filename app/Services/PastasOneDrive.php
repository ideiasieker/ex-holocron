<?php

namespace App\Services;

use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Qualificacao;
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
        $principal = $this->onedrive->garantirPasta($pastaDaArea['id'], self::nomeDePasta($codigo.' - '.mb_strtoupper($contato->nome)));

        return DB::transaction(function () use ($contato, $principal, $codigo, $autorId): PastaOneDrive {
            $contato->forceFill(['codigo_pasta' => $codigo])->saveQuietly();

            $pasta = $this->gravar($contato, PastaOneDrive::PRINCIPAL, $principal, $autorId);
            $this->gravar($contato, PastaOneDrive::DOCUMENTOS, $this->onedrive->garantirPasta($principal['id'], 'Documentos'), $autorId);
            $this->gravar($contato, PastaOneDrive::FINANCEIRO, $this->onedrive->garantirPasta($principal['id'], 'Financeiro'), $autorId);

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
        $principal = $this->onedrive->garantirPasta($pastaDoCliente->item_id, self::nomeDePasta(trim($codigo.' - '.$rotulo, ' -')));

        return DB::transaction(function () use ($processo, $principal, $codigo, $autorId): PastaOneDrive {
            $processo->forceFill(['codigo_pasta' => $codigo])->saveQuietly();

            $pasta = $this->gravar($processo, PastaOneDrive::PRINCIPAL, $principal, $autorId);
            $this->gravar($processo, PastaOneDrive::DOCUMENTOS, $this->onedrive->garantirPasta($principal['id'], 'Documentos'), $autorId);

            return $pasta;
        });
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
            $this->gravar($contato, PastaOneDrive::DOCUMENTOS, $this->onedrive->garantirPasta($item['id'], 'Documentos'), $autorId);
            $this->gravar($contato, PastaOneDrive::FINANCEIRO, $this->onedrive->garantirPasta($item['id'], 'Financeiro'), $autorId);

            return $pasta;
        });
    }

    /**
     * Pastas de cliente que já existem nas áreas, para o vínculo dos antigos.
     *
     * @return list<array{id: string, nome: string, area: string}>
     */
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

    private function clienteDoProcesso(Processo $processo): ?Contato
    {
        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();

        return $processo->contatos()->wherePivotIn('qualificacao_id', $clientes)->orderByDesc('processo_contato.principal')->first();
    }

    /**
     * @param  array<string, mixed>  $item
     */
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
