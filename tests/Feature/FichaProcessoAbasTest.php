<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Lancamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FichaProcessoAbasTest extends TestCase
{
    use RefreshDatabase;

    public function test_aba_financeiro_aparece_para_quem_acessa_o_financeiro(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $processo = Processo::factory()->create();
        Lancamento::factory()->create(['processo_id' => $processo->id, 'descricao' => 'Honorários do processo']);

        $this->actingAs($admin)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('Financeiro (1)')
            ->assertSee('Honorários do processo')
            ->assertSee('Monitoramento');
    }

    public function test_aba_financeiro_nao_aparece_sem_acesso_ao_financeiro(): void
    {
        $estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $processo = Processo::factory()->create();
        Lancamento::factory()->create(['processo_id' => $processo->id, 'descricao' => 'Honorários secretos']);

        $this->actingAs($estagiario)->get(route('processos.show', $processo))
            ->assertDontSee('Honorários secretos');
    }
}
