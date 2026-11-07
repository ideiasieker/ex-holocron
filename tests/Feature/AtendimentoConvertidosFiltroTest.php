<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Atendimento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtendimentoConvertidosFiltroTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtro_convertidos_mostra_so_atendimentos_com_processo(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $convertido = Atendimento::factory()->create(['descricao' => 'Atendimento convertido XYZ']);
        Processo::factory()->create(['atendimento_id' => $convertido->id]);
        Atendimento::factory()->create(['descricao' => 'Atendimento aberto ABC']);

        $this->actingAs($usuario)->get(route('atendimentos.index', ['convertidos' => 1]))
            ->assertOk()
            ->assertSee('Atendimento convertido XYZ')
            ->assertDontSee('Atendimento aberto ABC');

        $this->actingAs($usuario)->get(route('atendimentos.index'))
            ->assertOk()
            ->assertSee('Atendimento aberto ABC')
            ->assertDontSee('Atendimento convertido XYZ');
    }
}
