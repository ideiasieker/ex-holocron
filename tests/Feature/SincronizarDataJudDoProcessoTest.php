<?php

namespace Tests\Feature;

use App\Enums\TipoOabMonitorada;
use App\Jobs\ColetarPublicacoes;
use App\Jobs\SincronizarDataJudDoProcesso;
use App\Models\OabMonitorada;
use App\Models\Processo;
use App\Services\AndamentosDataJud;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SincronizarDataJudDoProcessoTest extends TestCase
{
    use RefreshDatabase;

    private function comunicacaoDoProcesso(string $numero): array
    {
        return [
            'id' => 555001, 'data_disponibilizacao' => '2026-11-02', 'siglaTribunal' => 'TJRJ', 'tipoComunicacao' => 'Intimação',
            'nomeOrgao' => 'Órgão fictício', 'texto' => 'Texto fictício.', 'numero_processo' => $numero, 'hash' => 'h-555001', 'ativo' => true,
        ];
    }

    public function test_coleta_que_liga_publicacao_a_processo_agenda_atualizacao_do_datajud(): void
    {
        Queue::fake();
        config(['services.comunica.url' => 'https://comunica.teste/api/v1']);

        $processo = Processo::factory()->create();
        $numero = preg_replace('/\D/', '', (string) $processo->numero_cnj);
        Http::fake(['comunica.teste/*' => Http::response(['count' => 1, 'items' => [$this->comunicacaoDoProcesso($numero)]])]);
        OabMonitorada::query()->create(['tipo' => TipoOabMonitorada::Sociedade, 'nome' => 'Teste', 'oab_numero' => '123456', 'oab_uf' => 'RJ', 'ativo' => true]);

        (new ColetarPublicacoes)->handle(app(ComunicaPje::class), app(ImportadorComunica::class));

        Queue::assertPushed(SincronizarDataJudDoProcesso::class, fn (SincronizarDataJudDoProcesso $job): bool => $job->processoId === $processo->id);
    }

    public function test_falha_do_datajud_nao_derruba_a_atualizacao_e_fica_registrada(): void
    {
        config(['services.datajud.chave' => null]);
        Log::spy();

        $processo = Processo::factory()->create();

        (new SincronizarDataJudDoProcesso($processo->id))->handle(app(AndamentosDataJud::class));

        Log::shouldHaveReceived('warning')->once();
    }
}
