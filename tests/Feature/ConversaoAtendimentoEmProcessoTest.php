<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversaoAtendimentoEmProcessoTest extends TestCase
{
    use RefreshDatabase;

    public function test_converter_abre_o_cadastro_preenchido_e_ao_salvar_o_atendimento_passa_a_acompanhar_o_processo(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $cliente = Contato::factory()->create();
        $area = Area::query()->firstOrCreate(['nome' => 'Cível'], ['ativo' => true]);
        $atendimento = Atendimento::factory()->create(['descricao' => 'Cobrança de honorários']);
        $atendimento->contatos()->attach($cliente->id, ['principal' => true]);

        $this->get(route('atendimentos.converter', $atendimento))
            ->assertRedirect(route('processos.create', ['atendimento' => $atendimento->codigo_publico, 'contato' => $cliente->codigo_publico]));

        $this->post(route('processos.store'), [
            'tipo' => 'extrajudicial',
            'objeto' => 'Cobrança de honorários',
            'area_id' => $area->id,
            'cliente_id' => $cliente->id,
            'atendimento_codigo' => $atendimento->codigo_publico,
            'nivel_acesso' => 'publico',
            'responsaveis' => [$admin->id],
        ])->assertSessionHasNoErrors();

        $processo = Processo::query()->latest('id')->firstOrFail();
        $this->assertSame($atendimento->id, $processo->refresh()->atendimento_id);

        $this->actingAs($admin)->get(route('atendimentos.index'))->assertDontSee('Cobrança de honorários');
        $this->actingAs($admin)->get(route('atendimentos.edit', $atendimento))->assertRedirect(route('processos.show', $processo));
        $this->actingAs($admin)->get(route('atendimentos.show', $atendimento))->assertOk()->assertSee('Cobrança de honorários');
    }
}
