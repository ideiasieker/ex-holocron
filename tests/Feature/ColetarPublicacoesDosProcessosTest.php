<?php

namespace Tests\Feature;

use App\Jobs\ColetarPublicacoesDosProcessos;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Services\ComunicaPje;
use App\Services\ImportadorComunica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ColetarPublicacoesDosProcessosTest extends TestCase
{
    use RefreshDatabase;

    public function test_importa_as_publicacoes_recentes_do_processo_pelo_numero_cnj(): void
    {
        $processo = Processo::factory()->create();
        $numero = preg_replace('/\D/', '', $processo->numero_cnj);

        Http::fake(['comunicaapi.pje.jus.br/*' => Http::response([
            'status' => 'success',
            'count' => 2,
            'items' => [
                ['id' => 901, 'numero_processo' => $numero, 'siglaTribunal' => 'TJRJ', 'data_disponibilizacao' => now()->toDateString(), 'tipoComunicacao' => 'Intimação', 'texto' => 'Recente'],
                ['id' => 902, 'numero_processo' => $numero, 'siglaTribunal' => 'TJRJ', 'data_disponibilizacao' => now()->subDays(20)->toDateString(), 'tipoComunicacao' => 'Intimação', 'texto' => 'Antiga'],
            ],
        ])]);

        (new ColetarPublicacoesDosProcessos)->handle(app(ComunicaPje::class), app(ImportadorComunica::class));

        $this->assertDatabaseHas('publicacoes', ['id_externo' => '901', 'processo_id' => $processo->id]);
        $this->assertDatabaseMissing('publicacoes', ['id_externo' => '902']);
        $this->assertSame(1, Publicacao::query()->count());
    }

    public function test_processo_desvinculado_do_datajud_continua_recebendo_publicacoes_do_djen(): void
    {
        $processo = Processo::factory()->create();
        $processo->monitoramento()->update(['ativo' => false]);
        $numero = preg_replace('/\D/', '', $processo->numero_cnj);

        Http::fake(['comunicaapi.pje.jus.br/*' => Http::response([
            'status' => 'success',
            'count' => 1,
            'items' => [
                ['id' => 903, 'numero_processo' => $numero, 'siglaTribunal' => 'TJRJ', 'data_disponibilizacao' => now()->toDateString(), 'tipoComunicacao' => 'Intimação', 'texto' => 'Sem vínculo'],
            ],
        ])]);

        (new ColetarPublicacoesDosProcessos)->handle(app(ComunicaPje::class), app(ImportadorComunica::class));

        $this->assertDatabaseHas('publicacoes', ['id_externo' => '903', 'processo_id' => $processo->id]);
    }
}
