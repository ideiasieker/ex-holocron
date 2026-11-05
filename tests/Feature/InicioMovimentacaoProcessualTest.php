<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\TipoOabMonitorada;
use App\Models\Andamento;
use App\Models\OabMonitorada;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InicioMovimentacaoProcessualTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_os_processos_do_mais_recente_ao_mais_antigo_com_link_para_a_ficha(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $antigo = Processo::factory()->create();
        $recente = Processo::factory()->create();
        $antigo->responsaveis()->attach($usuario);
        $recente->responsaveis()->attach($usuario);

        Andamento::factory()->create(['processo_id' => $antigo->id, 'data' => now()->subDays(3)]);
        Andamento::factory()->create(['processo_id' => $recente->id, 'data' => now()->subDay()]);

        $resposta = $this->actingAs($usuario)->get(route('inicio'))->assertOk();

        $lista = collect($resposta->viewData('movimentacoes'))->map(fn (array $item): int => $item['processo']->id)->all();
        $this->assertSame([$recente->id, $antigo->id], $lista);
        $resposta->assertSee(route('processos.show', $recente), false);
    }

    public function test_publicacao_do_djen_tem_olho_que_abre_em_lightbox(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $publicacao = Publicacao::factory()->create(['processo_id' => Processo::factory()->create()->id, 'data_disponibilizacao' => now()->subDay()]);

        $this->actingAs($admin)->get(route('inicio'))
            ->assertOk()
            ->assertViewHas('movimentacoes', fn ($movimentacoes): bool => $movimentacoes->first()['publicacao']?->id === $publicacao->id)
            ->assertSee('data-lightbox data-lightbox-titulo="Movimentação processual" href="'.route('publicacoes.show', $publicacao).'"', false)
            ->assertSee('aria-label="Ver publicação não lida do DJEN"', false)
            ->assertSee('hover:bg-acento-suave/70', false);
    }

    public function test_publicacao_tratada_mostra_icone_de_tarefa_e_cor_de_lida(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $publicacao = Publicacao::factory()->create([
            'processo_id' => Processo::factory()->create()->id,
            'data_disponibilizacao' => now()->subDay(),
            'situacao' => SituacaoPublicacao::Tratada,
        ]);

        $this->actingAs($admin)->get(route('inicio'))
            ->assertOk()
            ->assertSee('data-lightbox data-lightbox-titulo="Movimentação processual" href="'.route('publicacoes.show', $publicacao).'"', false)
            ->assertSee('aria-label="Ver publicação tratada do DJEN"', false)
            ->assertDontSee('aria-label="Ver publicação não lida do DJEN"', false)
            ->assertDontSee('hover:bg-acento-suave/70', false)
            ->assertSee('bg-superficie text-texto-secundario', false);
    }

    public function test_olho_aparece_mesmo_quando_a_movimentacao_do_datajud_e_mais_nova(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $processo = Processo::factory()->create();
        $publicacao = Publicacao::factory()->create(['processo_id' => $processo->id, 'data_disponibilizacao' => now()->subDays(2)]);
        Andamento::factory()->create(['processo_id' => $processo->id, 'data' => now()->subDay()]);

        $this->actingAs($admin)->get(route('inicio'))
            ->assertOk()
            ->assertViewHas('movimentacoes', fn ($movimentacoes): bool => $movimentacoes->first()['publicacao']?->id === $publicacao->id)
            ->assertSee('aria-label="Ver publicação não lida do DJEN"', false);
    }

    public function test_mostra_so_os_ultimos_5_dias(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $antigo = Processo::factory()->create();
        $recente = Processo::factory()->create();
        $antigo->responsaveis()->attach($usuario);
        $recente->responsaveis()->attach($usuario);

        Andamento::factory()->create(['processo_id' => $antigo->id, 'data' => now()->subDays(10)]);
        Andamento::factory()->create(['processo_id' => $recente->id, 'data' => now()->subDay()]);

        $lista = collect($this->actingAs($usuario)->get(route('inicio'))->viewData('movimentacoes'))->map(fn (array $item): int => $item['processo']->id)->all();

        $this->assertSame([$recente->id], $lista);
    }

    public function test_publicacao_de_sociedade_do_escritorio_aparece_para_todos_sem_link_se_nao_puder_ver_o_processo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $sociedade = OabMonitorada::query()->create(['tipo' => TipoOabMonitorada::Sociedade, 'nome' => 'Sociedade', 'oab_numero' => '1', 'oab_uf' => 'RJ', 'ativo' => true, 'criado_por' => $admin->id]);
        $processo = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Equipe]);
        $publicacao = Publicacao::factory()->create(['processo_id' => $processo->id, 'data_disponibilizacao' => now()->subDays(2)]);
        $publicacao->oabs()->attach($sociedade->id);

        $resposta = $this->actingAs($outro)->get(route('inicio'))->assertOk();

        $this->assertSame($processo->id, collect($resposta->viewData('movimentacoes'))->first()['processo']->id);
        $resposta->assertDontSee(route('processos.show', $processo), false);
    }

    public function test_publicacao_de_oab_de_outro_advogado_nao_aparece_se_nao_for_a_dele(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $dono = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $oab = OabMonitorada::query()->create(['tipo' => TipoOabMonitorada::Advogado, 'usuario_id' => $dono->id, 'nome' => 'Dono', 'oab_numero' => '2', 'oab_uf' => 'RJ', 'ativo' => true, 'criado_por' => $admin->id]);
        $publicacao = Publicacao::factory()->create(['processo_id' => Processo::factory()->create()->id]);
        $publicacao->oabs()->attach($oab->id);

        $this->actingAs($outro)->get(route('inicio'))->assertOk()
            ->assertViewHas('movimentacoes', fn ($movimentacoes): bool => $movimentacoes->isEmpty());
    }
}
