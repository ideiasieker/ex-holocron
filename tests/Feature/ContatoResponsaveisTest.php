<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\User;
use App\Services\CadastroContatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatoResponsaveisTest extends TestCase
{
    use RefreshDatabase;

    public function test_contato_aceita_varios_responsaveis_e_o_primeiro_fica_no_campo_antigo(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $bruno = User::factory()->semDoisFatores()->create();
        $contato = Contato::factory()->create();

        app(CadastroContatos::class)->atualizar($contato, ['responsaveis' => [$ana->id, $bruno->id]]);

        $this->assertCount(2, $contato->fresh()->responsaveis);
        $this->assertSame($ana->id, $contato->fresh()->responsavel_id);
    }

    public function test_esvaziar_a_lista_remove_os_responsaveis(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $contato = Contato::factory()->create(['responsavel_id' => $ana->id]);
        $contato->responsaveis()->sync([$ana->id]);

        app(CadastroContatos::class)->atualizar($contato, ['responsaveis' => []]);

        $this->assertCount(0, $contato->fresh()->responsaveis);
        $this->assertNull($contato->fresh()->responsavel_id);
    }
}
