<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Services\FluxoJuridico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversaoDataUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversao_grava_data_e_usuario_que_converteram(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $atendimento = Atendimento::factory()->create();
        $cliente = Contato::factory()->create();
        $atendimento->contatos()->attach($cliente->id, ['principal' => true]);

        $processo = app(FluxoJuridico::class)->abrirProcessoDoAtendimento($atendimento, 'Objeto', Area::factory()->create()->id);

        $processo->refresh();
        $this->assertNotNull($processo->convertido_em);
        $this->assertSame($usuario->id, $processo->convertido_por);
    }
}
