<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoOabMonitorada;
use App\Models\OabMonitorada;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Configurações › Integrações › OABs monitoradas: quem é pesquisado nos
 * canais de publicação e quem recebe as publicações.
 */
class OabMonitoradaTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogada;

    private User $estagiario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogada = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Lima']);
        $this->estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
    }

    public function test_advogado_com_oab_no_cadastro_so_precisa_de_quem_recebe(): void
    {
        $this->advogada->update(['oab_numero' => '123456', 'oab_uf' => 'RJ']);

        $this->actingAs($this->administrador)->get(route('configuracoes.integracoes.oabs.index'))
            ->assertOk()->assertSee('Advogados do escritório com OAB no cadastro')->assertSee('OAB/RJ 123456');

        $this->actingAs($this->administrador)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario',
            'usuario_id' => $this->advogada->id,
            'destinatarios' => [$this->advogada->id, $this->estagiario->id],
        ])->assertSessionHasNoErrors();

        $oab = OabMonitorada::query()->sole();
        $this->assertSame('OAB/RJ 123456', $oab->inscricao());
        $this->assertNull($oab->oab_numero);
        $this->assertEqualsCanonicalizing([$this->advogada->id, $this->estagiario->id], $oab->destinatarios->pluck('id')->all());
    }

    public function test_advogado_do_escritorio_sem_oab_recebe_a_inscricao_no_cadastro(): void
    {
        $this->actingAs($this->administrador)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario',
            'usuario_id' => $this->advogada->id,
            'destinatarios' => [$this->advogada->id],
        ])->assertSessionHasErrors('oab_numero', null, 'nova');

        $this->actingAs($this->administrador)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'usuario',
            'usuario_id' => $this->advogada->id,
            'oab_numero' => '98.765',
            'oab_uf' => 'SP',
            'destinatarios' => [$this->advogada->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('98765', $this->advogada->fresh()->oab_numero);
        $this->assertSame('SP', $this->advogada->fresh()->oab_uf);
    }

    public function test_sociedade_e_advogado_de_fora_com_oab_propria_sem_repetir(): void
    {
        $this->actingAs($this->administrador)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'sociedade',
            'nome' => 'Djuric Sociedade de Advogados',
            'oab_numero' => '1234',
            'oab_uf' => 'RJ',
            'destinatarios' => [$this->administrador->id],
        ])->assertSessionHasNoErrors();

        $sociedade = OabMonitorada::query()->sole();
        $this->assertSame(TipoOabMonitorada::Sociedade, $sociedade->tipo);
        $this->assertSame('OAB/RJ 1234 (sociedade)', $sociedade->inscricao());

        $this->actingAs($this->administrador)->post(route('configuracoes.integracoes.oabs.store'), [
            'origem' => 'externo',
            'nome' => 'Outro',
            'oab_numero' => '1234',
            'oab_uf' => 'RJ',
            'destinatarios' => [$this->administrador->id],
        ])->assertSessionHasErrors('oab_numero', null, 'nova');

        // Pausar a pesquisa e trocar quem recebe.
        $this->actingAs($this->administrador)->put(route('configuracoes.integracoes.oabs.update', $sociedade), [
            'destinatarios' => [$this->advogada->id],
            'ativo' => 0,
        ])->assertRedirect();

        $this->assertFalse($sociedade->fresh()->ativo);
        $this->assertSame([$this->advogada->id], $sociedade->destinatarios()->pluck('users.id')->all());
    }

    public function test_so_o_administrador_mexe_nas_oabs(): void
    {
        $this->actingAs($this->advogada)->get(route('configuracoes.integracoes.oabs.index'))->assertForbidden();
        $this->actingAs($this->advogada)->post(route('configuracoes.integracoes.oabs.store'), ['origem' => 'externo'])->assertForbidden();
    }
}
