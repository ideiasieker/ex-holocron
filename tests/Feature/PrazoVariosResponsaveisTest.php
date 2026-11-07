<?php

namespace Tests\Feature;

use App\Models\Prazo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrazoVariosResponsaveisTest extends TestCase
{
    use RefreshDatabase;

    public function test_prazo_aceita_varios_responsaveis_e_qualquer_um_marcado_ve_o_prazo(): void
    {
        $primeiro = User::factory()->semDoisFatores()->create();
        $segundo = User::factory()->semDoisFatores()->create();
        $prazo = Prazo::factory()->create(['responsavel_id' => $primeiro->id]);
        $prazo->responsaveis()->sync([$primeiro->id, $segundo->id]);

        $this->assertCount(2, $prazo->fresh()->responsaveis);
        $this->assertTrue($prazo->fresh()->visivelPara($segundo));
    }
}
