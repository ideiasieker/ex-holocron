<?php

namespace Tests\Feature;

use App\Jobs\ColetarPublicacoesDosProcessos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RelerPublicacoesDosProcessosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_comando_fraciona_a_leitura_por_mes_ate_hoje(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-15 10:00', 'America/Sao_Paulo'));
        Queue::fake();

        $this->artisan('publicacoes:reler-processos', ['--desde' => '2026-01-01'])->assertSuccessful();

        Queue::assertPushed(ColetarPublicacoesDosProcessos::class, 3);
    }

    public function test_comando_recusa_data_futura(): void
    {
        Queue::fake();

        $this->artisan('publicacoes:reler-processos', ['--desde' => '2999-01-01'])->assertFailed();

        Queue::assertNothingPushed();
    }
}
