<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\Contrato;
use App\Models\DocumentoGerado;
use App\Models\User;
use App\Services\Contratos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisoAssinaturaContratoTest extends TestCase
{
    use RefreshDatabase;

    private function contratoGeradoHa(int $dias): Contrato
    {
        $contrato = Contrato::query()->create([
            'contato_id' => Contato::factory()->create()->id,
            'tipo' => 'contrato',
            'situacao' => Contrato::GERADO,
            'quantidade_parcelas' => 0,
        ]);

        $documento = DocumentoGerado::query()->create([
            'contrato_id' => $contrato->id,
            'nome' => 'Contrato de teste',
            'docx_item_id' => 'docx-1',
        ]);
        $documento->forceFill(['created_at' => now()->subDays($dias)])->saveQuietly();

        return $contrato;
    }

    public function test_avisa_atendimento_e_administrador_uma_unica_vez(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atendimento = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Atendimento]);
        $this->contratoGeradoHa(8);

        $this->assertSame(1, app(Contratos::class)->avisarAssinaturasAtrasadas());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $atendimento->notifications()->count());

        // Segunda execução do agendamento não repete o aviso.
        $this->assertSame(0, app(Contratos::class)->avisarAssinaturasAtrasadas());
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_nao_avisa_antes_de_7_dias_nem_contrato_assinado(): void
    {
        User::factory()->administrador()->semDoisFatores()->create();
        $this->contratoGeradoHa(3);
        $assinado = $this->contratoGeradoHa(10);
        $assinado->update(['situacao' => Contrato::ASSINADO]);

        $this->assertSame(0, app(Contratos::class)->avisarAssinaturasAtrasadas());
    }
}
