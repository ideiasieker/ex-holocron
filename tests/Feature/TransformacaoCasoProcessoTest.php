<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\TipoProcesso;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransformacaoCasoProcessoTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
    }

    public function test_caso_com_cnj_vira_processo_judicial_em_andamento(): void
    {
        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer, 'tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        $cnj = Processo::factory()->make()->numero_cnj;

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.processo', $caso), ['numero_cnj' => $cnj])
            ->assertSessionHasNoErrors();

        $caso->refresh();
        $this->assertSame(EtapaProcesso::EmAndamento, $caso->etapa);
        $this->assertSame(TipoProcesso::Judicial, $caso->tipo);
        $this->assertSame($cnj, $caso->numero_cnj);
    }

    public function test_caso_sem_cnj_vira_extrajudicial_com_data_de_hoje(): void
    {
        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer, 'tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.processo', $caso))
            ->assertSessionHasNoErrors();

        $caso->refresh();
        $this->assertSame(EtapaProcesso::EmAndamento, $caso->etapa);
        $this->assertSame(TipoProcesso::Extrajudicial, $caso->tipo);
        $this->assertNull($caso->numero_cnj);
        $this->assertSame(now()->toDateString(), $caso->data_distribuicao->toDateString());
    }

    public function test_transformacao_entra_na_linha_do_tempo_da_ficha(): void
    {
        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer, 'tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);

        $this->actingAs($this->administrador)->post(route('processos.transformar.processo', $caso));

        $this->assertDatabaseHas('processo_linha_tempo', ['processo_id' => $caso->id, 'tipo' => 'protocolado']);

        $this->actingAs($this->administrador)
            ->get(route('processos.show', $caso))
            ->assertSee('Transformado em processo');
    }

    public function test_cnj_invalido_nao_transforma(): void
    {
        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer, 'tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.processo', $caso), ['numero_cnj' => '123'])
            ->assertSessionHasErrors('numero_cnj');

        $this->assertSame(EtapaProcesso::Fazer, $caso->fresh()->etapa);
    }

    public function test_processo_volta_a_caso_mantendo_cnj_e_tipo(): void
    {
        $processo = Processo::factory()->create(['etapa' => EtapaProcesso::EmAndamento]);
        $cnj = $processo->numero_cnj;

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.caso', $processo))
            ->assertSessionHasNoErrors();

        $processo->refresh();
        $this->assertSame(EtapaProcesso::Fazer, $processo->etapa);
        $this->assertSame(TipoProcesso::Judicial, $processo->tipo);
        $this->assertSame($cnj, $processo->numero_cnj);
    }

    public function test_so_cabe_transformar_caso_em_processo_e_vice_versa(): void
    {
        $processo = Processo::factory()->create(['etapa' => EtapaProcesso::EmAndamento]);

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.processo', $processo), ['numero_cnj' => ''])
            ->assertSessionHasErrors('numero_cnj');

        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer, 'numero_cnj' => null, 'tipo' => TipoProcesso::Extrajudicial]);

        $this->actingAs($this->administrador)
            ->post(route('processos.transformar.caso', $caso))
            ->assertSessionHasErrors('numero_cnj');
    }
}
