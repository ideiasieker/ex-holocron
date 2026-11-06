<?php

namespace Tests\Feature;

use App\Enums\TipoProcesso;
use App\Jobs\SincronizarProcessoDataJud;
use App\Models\Processo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class SincronizacaoImediataDataJudTest extends TestCase
{
    use RefreshDatabase;

    public function test_cnj_informado_em_processo_judicial_dispara_a_consulta_imediata(): void
    {
        $processo = Processo::factory()->create(['tipo' => TipoProcesso::Judicial, 'numero_cnj' => '00012347220248190001']);

        Bus::assertDispatched(SincronizarProcessoDataJud::class, fn (SincronizarProcessoDataJud $job): bool => $job->processoId === $processo->id);
    }

    public function test_processo_sem_cnj_nao_dispara_a_consulta(): void
    {
        Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);

        Bus::assertNotDispatched(SincronizarProcessoDataJud::class);
    }
}
