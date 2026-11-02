<?php

namespace Tests\Feature;

use App\Models\Processo;
use App\Models\ProcessoVinculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoVinculosListaTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_mostra_quantos_recursos_e_apensos_o_principal_tem(): void
    {
        $this->entrarComDoisFatores();
        $principal = Processo::factory()->create(['tipo_acao' => 'Ação principal']);
        $recurso = Processo::factory()->create(['tipo_acao' => 'Agravo de instrumento']);
        $apenso = Processo::factory()->create(['tipo_acao' => 'Execução apensa']);
        ProcessoVinculo::query()->create(['processo_principal_id' => $principal->id, 'processo_id' => $recurso->id, 'tipo' => 'recurso']);
        ProcessoVinculo::query()->create(['processo_principal_id' => $principal->id, 'processo_id' => $apenso->id, 'tipo' => 'apenso']);

        $this->get(route('processos.index'))
            ->assertOk()
            ->assertSee('Recursos: 1')
            ->assertSee('Apensos: 1')
            ->assertSee('Recurso');
    }

    public function test_filtro_de_vinculo_lista_principal_e_vinculado(): void
    {
        $this->entrarComDoisFatores();
        $principal = Processo::factory()->create(['tipo_acao' => 'Ação principal']);
        $recurso = Processo::factory()->create(['tipo_acao' => 'Agravo de instrumento']);
        $semVinculo = Processo::factory()->create(['tipo_acao' => 'Ação sem vínculo']);
        ProcessoVinculo::query()->create(['processo_principal_id' => $principal->id, 'processo_id' => $recurso->id, 'tipo' => 'recurso']);

        $titulos = $this->get(route('processos.index', ['vinculo' => 'recurso']))
            ->assertOk()
            ->viewData('processos')
            ->pluck('tipo_acao')
            ->all();

        $this->assertEqualsCanonicalizing(['Ação principal', 'Agravo de instrumento'], $titulos);
        $this->assertNotContains($semVinculo->tipo_acao, $titulos);
    }
}
