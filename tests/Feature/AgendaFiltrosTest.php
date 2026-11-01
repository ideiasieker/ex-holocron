<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaFiltrosTest extends TestCase
{
    use RefreshDatabase;

    public function test_agrupa_as_situacoes_nos_tres_grupos_de_status(): void
    {
        $this->assertSame('concluido', Agenda::grupoStatus('realizado'));
        $this->assertSame('concluido', Agenda::grupoStatus('feita'));
        $this->assertSame('cancelado', Agenda::grupoStatus('cancelada'));
        $this->assertSame('aberto', Agenda::grupoStatus('pendente'));
        $this->assertSame('aberto', Agenda::grupoStatus('designada'));
    }

    public function test_tela_aceita_filtro_de_tipo_e_status_em_lista(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('agenda.index', ['modo' => 'lista', 'tipos' => ['tarefa'], 'status' => ['aberto', 'concluido']]))
            ->assertOk()
            ->assertSee('Filtrar por')
            ->assertSee('name="status[]"', false);

        $this->actingAs($usuario)->get(route('agenda.index', ['status' => ['inexistente']]))->assertSessionHasErrors('status.0');
    }
}
