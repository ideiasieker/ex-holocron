<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaProcessoPastaClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_busca_de_processo_encontra_pelo_nome_e_pela_pasta_do_cliente(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $cliente = Contato::factory()->create(['nome' => 'Mercado Vitória Ltda', 'codigo_pasta' => 'N777']);

        app(FluxoJuridico::class)->abrirProcesso($cliente, [
            'tipo' => TipoProcesso::Extrajudicial,
            'area_id' => Area::factory()->create()->id,
            'objeto' => 'Cobrança de teste.',
        ], [$advogado->id => ['papel' => 'Responsável']]);

        $this->actingAs($advogado)->get(route('processos.index', ['q' => 'Vitória']))->assertSee('Mercado Vitória Ltda');
        $this->actingAs($advogado)->get(route('processos.index', ['q' => 'N777']))->assertSee('Mercado Vitória Ltda');
        $this->assertSame(1, Processo::query()->count());
    }
}
