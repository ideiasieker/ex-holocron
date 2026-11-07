<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Processo;
use App\Models\User;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoIncompletoTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtro_incompletos_mostra_so_processos_sem_area(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $semArea = Processo::factory()->create(['area_id' => null]);
        $comArea = Processo::factory()->create();

        $resposta = $this->actingAs($advogado)->get(route('processos.index', ['incompletos' => 1]))->assertOk();

        $resposta->assertSee(NumeroCnj::formatar($semArea->numero_cnj) ?? $semArea->numero_cnj, false);
        $resposta->assertSee('Incompleto');
        $resposta->assertDontSee(NumeroCnj::formatar($comArea->numero_cnj) ?? $comArea->numero_cnj, false);
    }

    public function test_ficha_mostra_aviso_de_cadastro_incompleto(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create(['area_id' => null]);

        $this->actingAs($advogado)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('Cadastro incompleto: falta definir a área');
    }
}
