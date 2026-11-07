<?php

namespace Tests\Feature;

use App\Enums\SituacaoPrazo;
use App\Models\EstadoPrazo;
use App\Models\Prazo;
use App\Models\User;
use App\Services\Prazos;
use App\Support\DiasUteis;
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

    public function test_aviso_de_vencimento_chega_a_todos_os_responsaveis_uma_vez(): void
    {
        $primeiro = User::factory()->semDoisFatores()->create();
        $segundo = User::factory()->semDoisFatores()->create();
        $prazo = Prazo::factory()->create([
            'responsavel_id' => $primeiro->id,
            'data_fim' => DiasUteis::somar(today(), 1)->toDateString(),
            'estado_id' => EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id,
        ]);
        $prazo->responsaveis()->sync([$primeiro->id, $segundo->id]);

        app(Prazos::class)->avisarVencimentos();
        app(Prazos::class)->avisarVencimentos();

        $this->assertSame(1, $primeiro->notifications()->count());
        $this->assertSame(1, $segundo->notifications()->count());
    }
}
