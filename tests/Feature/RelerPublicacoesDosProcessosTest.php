<?php

namespace Tests\Feature;

use App\Jobs\ColetarPublicacoesDosProcessos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RelerPublicacoesDosProcessosTest extends TestCase
{
    use RefreshDatabase;

    public function test_comando_envia_a_leitura_para_a_fila_desde_a_data_informada(): void
    {
        Queue::fake();

        $this->artisan('publicacoes:reler-processos', ['--desde' => '2026-01-01'])->assertSuccessful();

        Queue::assertPushed(ColetarPublicacoesDosProcessos::class, 1);
    }

    public function test_comando_recusa_data_futura(): void
    {
        Queue::fake();

        $this->artisan('publicacoes:reler-processos', ['--desde' => '2999-01-01'])->assertFailed();

        Queue::assertNothingPushed();
    }
}
