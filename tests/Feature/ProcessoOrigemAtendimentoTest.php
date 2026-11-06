<?php

namespace Tests\Feature;

use App\Models\Atendimento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoOrigemAtendimentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_ficha_do_processo_mostra_o_atendimento_de_origem(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $atendimento = Atendimento::factory()->create(['descricao' => 'Consulta inicial sobre cobrança']);
        $processo = Processo::factory()->create(['atendimento_id' => $atendimento->id]);

        $this->actingAs($admin)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('Originado do atendimento')
            ->assertSee('Consulta inicial sobre cobrança');
    }
}
