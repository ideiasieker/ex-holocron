<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Models\Processo;
use App\Models\ProcessoMonitorado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataJudEncerradoTest extends TestCase
{
    use RefreshDatabase;

    public function test_processo_encerrado_desativa_a_consulta_no_datajud(): void
    {
        $processo = Processo::factory()->create();
        $processo->update(['numero_cnj' => '00012347220248190001']);
        $this->assertTrue(ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole()->ativo);

        $processo->update(['etapa' => EtapaProcesso::Concluido]);

        $this->assertFalse(ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole()->ativo);
    }
}
