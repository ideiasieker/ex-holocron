<?php

namespace App\Console\Commands;

use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Contrato;
use App\Models\ModeloDocumento;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Services\OneDrive;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Validação somente leitura para rodar em produção antes de liberar o uso. Não cria, não move e não apaga nada.
 */
#[Signature('holocron:validar-producao')]
#[Description('Confere, sem alterar nada, pastas, áreas, modelos, assinaturas e contratos assinados')]
class ValidarMigracaoProducao extends Command
{
    private int $ok = 0;

    private int $falhas = 0;

    public function handle(OneDrive $onedrive): int
    {
        $this->validarAreas($onedrive);
        $this->validarModelos($onedrive);
        $this->validarAssinaturas();
        $this->validarContratosAssinados($onedrive);
        $this->validarPastasDosClientes($onedrive);

        $this->newLine();
        $this->info("Conferências ok: {$this->ok}. Pendências: {$this->falhas}.");

        return $this->falhas === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function confere(bool $condicao, string $mensagem): void
    {
        if ($condicao) {
            $this->ok++;
            $this->line("  OK    {$mensagem}");

            return;
        }

        $this->falhas++;
        $this->warn("  FALTA {$mensagem}");
    }

    private function validarAreas(OneDrive $onedrive): void
    {
        $this->info('Áreas e pastas');

        foreach (Area::query()->whereNotNull('pasta_nome')->get() as $area) {
            $this->line("  INFO  {$area->nome} (pasta \"{$area->pasta_nome}\"): criar pastas de documentos = ".($area->cria_pastas_documentos ? 'sim' : 'não'));
        }

        foreach (['n - novos', 'cr - criminal'] as $nomeEsperado) {
            $this->confere(Area::query()->whereRaw('LOWER(pasta_nome) = ?', [$nomeEsperado])->where('cria_pastas_documentos', true)->exists(),
                "pasta \"{$nomeEsperado}\" marcada para criar pastas de documentos");
        }
    }

    private function validarModelos(OneDrive $onedrive): void
    {
        $this->info('Modelos de documento');

        foreach (ModeloDocumento::query()->where('ativo', true)->get() as $modelo) {
            $this->confere($this->itemExiste($onedrive, $modelo->item_onedrive_id), "modelo \"{$modelo->nome}\" existe no OneDrive");
        }
    }

    private function validarAssinaturas(): void
    {
        $this->info('Assinaturas (disco privado)');

        foreach (User::query()->whereNotNull('assinatura_caminho')->get() as $usuario) {
            $this->confere(Storage::disk('local')->exists($usuario->assinatura_caminho), "assinatura de {$usuario->name} está no disco");
        }
    }

    private function validarContratosAssinados(OneDrive $onedrive): void
    {
        $this->info('Contratos com via assinada');

        foreach (Contrato::query()->whereNotNull('documento_assinado_item_id')->get() as $contrato) {
            $this->confere($this->itemExiste($onedrive, $contrato->documento_assinado_item_id), "via assinada do contrato {$contrato->id} existe no OneDrive");
        }
    }

    private function validarPastasDosClientes(OneDrive $onedrive): void
    {
        $this->info('Pastas de documentos dos clientes (áreas marcadas)');
        // Só clientes de áreas com a opção ligada devem ter as quatro pastas; o resto é informado, não cobrado.

        $principais = PastaOneDrive::query()->where('referencia_type', (new Contato)->getMorphClass())
            ->where('tipo', PastaOneDrive::PRINCIPAL)->get()
            ->filter(fn (PastaOneDrive $pasta): bool => $this->clienteDeAreaComPastas($pasta))
            ->values();

        foreach ($principais as $principal) {
            foreach ([PastaOneDrive::DOCUMENTOS, PastaOneDrive::FINANCEIRO, PastaOneDrive::CONTRATOS, PastaOneDrive::TAREFAS] as $tipo) {
                $registro = PastaOneDrive::query()->where('referencia_type', $principal->referencia_type)
                    ->where('referencia_id', $principal->referencia_id)->where('tipo', $tipo)->first();

                $this->confere($registro !== null && $this->itemExiste($onedrive, $registro->item_id),
                    "{$principal->nome}: pasta {$tipo} existe no OneDrive");
            }
        }
    }

    private function clienteDeAreaComPastas(PastaOneDrive $pasta): bool
    {
        $codigo = mb_strtoupper((string) $pasta->referencia?->codigo_pasta);
        $prefixos = Area::query()->where('cria_pastas_documentos', true)->whereNotNull('pasta_prefixo')->pluck('pasta_prefixo')->map(fn (string $p): string => mb_strtoupper($p));

        return $codigo !== '' && $prefixos->contains(fn (string $p): bool => str_starts_with($codigo, $p));
    }

    private function itemExiste(OneDrive $onedrive, ?string $itemId): bool
    {
        if (blank($itemId)) {
            return false;
        }

        try {
            $onedrive->dados($itemId);

            return true;
        } catch (OneDriveException|Throwable) {
            return false;
        }
    }
}
