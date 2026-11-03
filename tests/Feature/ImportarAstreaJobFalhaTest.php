<?php

namespace Tests\Feature;

use App\Jobs\ImportarAstreaJob;
use App\Services\EstadoImportacaoAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ImportarAstreaJobFalhaTest extends TestCase
{
    use RefreshDatabase;

    public function test_falha_definitiva_do_job_libera_a_importacao(): void
    {
        Storage::fake('local');

        EstadoImportacaoAstrea::gravar([
            'status' => EstadoImportacaoAstrea::EM_ANDAMENTO,
            'atualizado_em' => now()->toIso8601String(),
        ]);
        $this->assertTrue(EstadoImportacaoAstrea::emAndamento());

        (new ImportarAstreaJob('importacoes-astrea/teste'))->failed(new RuntimeException('worker reiniciado'));

        $this->assertSame(EstadoImportacaoAstrea::ERRO, EstadoImportacaoAstrea::ler()['status']);
        $this->assertFalse(EstadoImportacaoAstrea::emAndamento());
    }
}
