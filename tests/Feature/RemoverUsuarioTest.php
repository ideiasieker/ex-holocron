<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemoverUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_remocao_transfere_os_vinculos_para_o_advogado_principal(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $principal = User::factory()->semDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $saindo = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $tarefa = Tarefa::factory()->create(['criado_por' => $saindo->id]);
        $tarefa->responsaveis()->attach($saindo);

        $this->actingAs($administrador)->delete(route('usuarios.destroy', $saindo), ['motivo' => 'Saiu do escritório'])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame($principal->id, $tarefa->fresh()->criado_por);
        $this->assertTrue($tarefa->responsaveis()->whereKey($principal->id)->exists());
        $this->assertSoftDeleted('users', ['id' => $saindo->id]);
    }

    public function test_sem_advogado_principal_nao_remove_quem_tem_vinculos(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $saindo = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        Tarefa::factory()->create(['criado_por' => $saindo->id]);

        $this->actingAs($administrador)->delete(route('usuarios.destroy', $saindo), ['motivo' => 'Saiu'])
            ->assertSessionHasErrors('usuario');

        $this->assertNotSoftDeleted('users', ['id' => $saindo->id]);
    }

    public function test_administrador_nao_remove_a_propria_conta(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->delete(route('usuarios.destroy', $administrador), ['motivo' => 'Teste'])
            ->assertSessionHasErrors('usuario');
    }

    public function test_advogado_nao_remove_usuarios(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->delete(route('usuarios.destroy', $outro), ['motivo' => 'Teste'])->assertForbidden();
    }
}
