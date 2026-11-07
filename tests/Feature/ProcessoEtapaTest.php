<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\Perfil;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoEtapaTest extends TestCase
{
    use RefreshDatabase;

    private function advogado(): User
    {
        return User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosDoProcesso(array $extra = []): array
    {
        return [
            'tipo' => 'extrajudicial',
            'cliente_id' => Contato::factory()->create()->id,
            'responsaveis' => [$this->advogado()->id],
            'area_id' => Area::factory()->create()->id,
            'nivel_acesso' => 'publico',
            'objeto' => 'Contrato de locação',
            'etapa' => 'fazer',
            ...$extra,
        ];
    }

    public function test_concluir_sem_motivo_mostra_erro(): void
    {
        $this->actingAs($this->advogado())
            ->post(route('processos.store'), $this->dadosDoProcesso(['etapa' => 'concluido']))
            ->assertSessionHasErrors('motivo_conclusao');
    }

    public function test_concluir_com_motivo_grava_a_etapa_e_o_motivo(): void
    {
        $this->actingAs($this->advogado())
            ->post(route('processos.store'), $this->dadosDoProcesso(['etapa' => 'concluido', 'motivo_conclusao' => 'Acordo homologado']))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('processos', ['etapa' => 'concluido', 'motivo_conclusao' => 'Acordo homologado']);
    }

    public function test_motivo_nao_fica_gravado_fora_da_etapa_concluido(): void
    {
        $this->actingAs($this->advogado())
            ->post(route('processos.store'), $this->dadosDoProcesso(['etapa' => 'em_andamento', 'motivo_conclusao' => 'Não deveria ficar']))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('processos', ['etapa' => 'em_andamento', 'motivo_conclusao' => null]);
    }

    public function test_status_separa_ativos_de_encerrados(): void
    {
        $ativo = Processo::factory()->create(['etapa' => EtapaProcesso::EmAndamento]);
        $encerrado = Processo::factory()->create(['etapa' => EtapaProcesso::Concluido]);
        $administrador = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        $this->actingAs($administrador)
            ->get(route('processos.index', ['status' => 'encerrados']))
            ->assertSee(route('processos.show', $encerrado))
            ->assertDontSee(route('processos.show', $ativo));

        $this->actingAs($administrador)
            ->get(route('processos.index', ['status' => 'ativos']))
            ->assertSee(route('processos.show', $ativo))
            ->assertDontSee(route('processos.show', $encerrado));
    }

    public function test_cabecalho_tem_titulo_e_botoes_de_exportar_e_novo_processo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('processos.index'))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Novo processo')
            ->assertDontSee('Consultar nos tribunais')
            ->assertSee('Filtros avançados');
    }

    public function test_lista_filtra_pela_etapa(): void
    {
        $inicial = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer]);
        $encerrado = Processo::factory()->create(['etapa' => EtapaProcesso::Concluido]);

        $administrador = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        $this->actingAs($administrador)
            ->get(route('processos.index', ['etapa' => 'concluido']))
            ->assertOk()
            ->assertSee(route('processos.show', $encerrado))
            ->assertDontSee(route('processos.show', $inicial));
    }

    public function test_rotulo_caso_ou_processo_pela_etapa(): void
    {
        $this->assertSame('Caso', (new Processo(['etapa' => EtapaProcesso::Fazer]))->rotuloNatureza());
        $this->assertSame('Processo', (new Processo(['etapa' => EtapaProcesso::EmAndamento]))->rotuloNatureza());
    }

    public function test_filtro_caso_ou_processo_pela_etapa(): void
    {
        $caso = Processo::factory()->create(['etapa' => EtapaProcesso::Fazer]);
        $processo = Processo::factory()->create(['etapa' => EtapaProcesso::EmAndamento]);
        $administrador = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        $this->actingAs($administrador)->get(route('processos.index', ['natureza' => 'caso']))
            ->assertOk()->assertSee(route('processos.show', $caso))->assertDontSee(route('processos.show', $processo));

        $this->actingAs($administrador)->get(route('processos.index', ['natureza' => 'processo']))
            ->assertOk()->assertSee(route('processos.show', $processo))->assertDontSee(route('processos.show', $caso));
    }
}
