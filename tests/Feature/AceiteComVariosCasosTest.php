<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoHonorario;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\FluxoJuridico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AceiteComVariosCasosTest extends TestCase
{
    use RefreshDatabase;

    public function test_aceite_abre_um_processo_por_caso_com_tarefa_so_nos_marcados(): void
    {
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $area = Area::factory()->create();
        $atendimento = Atendimento::factory()->create(['area_id' => $area->id]);
        $atendimento->contatos()->attach(Contato::factory()->create()->id, ['principal' => true]);
        $proposta = AtendimentoProposta::query()->create([
            'atendimento_id' => $atendimento->id, 'versao' => 1, 'tipo_honorario' => TipoHonorario::Inicial, 'valor' => 3000,
        ]);

        $processos = app(FluxoJuridico::class)->aceitarProposta($proposta, $principal, [
            ['objeto' => 'Guarda', 'area_id' => $area->id, 'tarefa' => true],
            ['objeto' => 'Regulamentação de visitas', 'area_id' => null, 'tarefa' => false],
        ]);

        $this->assertCount(2, $processos);
        $this->assertSame(['Guarda', 'Regulamentação de visitas'], array_map(fn (Processo $p) => $p->objeto, $processos));
        $this->assertTrue(collect($processos)->every(fn (Processo $p) => $p->atendimento_id === $atendimento->id));
        $this->assertSame($area->id, $processos[1]->area_id);
        $this->assertSame(1, Tarefa::query()->whereIn('processo_id', [$processos[0]->id, $processos[1]->id])->count());
    }

    public function test_abrir_outro_caso_e_associar_processo_existente(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atendimento = Atendimento::factory()->create(['area_id' => Area::factory()->create()->id]);
        $atendimento->contatos()->attach(Contato::factory()->create()->id, ['principal' => true]);

        $this->actingAs($admin)
            ->post(route('atendimentos.casos.store', $atendimento), ['objeto' => 'Regulamentação de visitas', 'tarefa' => '1'])
            ->assertSessionHasNoErrors();

        $caso = Processo::query()->where('objeto', 'Regulamentação de visitas')->sole();
        $this->assertSame($atendimento->id, $caso->atendimento_id);
        $this->assertSame(1, Tarefa::query()->where('processo_id', $caso->id)->count());

        $existente = Processo::factory()->create(['atendimento_id' => null]);

        $this->actingAs($admin)
            ->post(route('atendimentos.processos.associar', $atendimento), ['processo' => $existente->numero_cnj])
            ->assertSessionHasNoErrors();

        $this->assertSame($atendimento->id, $existente->fresh()->atendimento_id);
        $this->assertCount(2, $atendimento->fresh()->processos);
    }
}
