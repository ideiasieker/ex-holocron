<?php

namespace Tests\Feature;

use App\Models\DisparoConfiguracao;
use App\Models\User;
use App\Services\Disparos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisparosEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_ve_a_tela_com_os_tipos_de_disparo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('configuracoes.disparos.index'))
            ->assertOk()
            ->assertSee('Lembrete de audiência')
            ->assertSee('Resumo da manhã')
            ->assertSee('Aviso de lembrete não enviado');
    }

    public function test_usuario_comum_nao_acessa_a_tela(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('configuracoes.disparos.index'))->assertForbidden();
    }

    public function test_salvar_muda_ligado_antecedencia_e_texto_do_lembrete(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.disparos.salvar', Disparos::LEMBRETE_AUDIENCIA), [
            'ativo' => '1',
            'antecedencia_horas' => '48',
            'assunto' => 'Audiência {data}',
            'corpo' => 'Olá, {nome}. Audiência em {data} às {hora}.',
        ])->assertRedirect();

        $configuracao = Disparos::configuracao(Disparos::LEMBRETE_AUDIENCIA);
        $this->assertTrue($configuracao['ativo']);
        $this->assertSame(48, $configuracao['antecedencia_horas']);
        $this->assertSame('Audiência {data}', $configuracao['assunto']);
        $this->assertSame(['cliente'], $configuracao['destinatarios']);
    }

    public function test_aviso_interno_aceita_so_responsavel_e_administrador(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.disparos.salvar', Disparos::AVISO_FALHA_LEMBRETE), [
            'ativo' => '1',
            'destinatarios' => ['administrador', 'cliente'],
            'assunto' => 'Lembrete não enviado a {nome}',
            'corpo' => 'Motivo: {motivo}',
        ])->assertRedirect();

        $this->assertSame(['administrador'], Disparos::configuracao(Disparos::AVISO_FALHA_LEMBRETE)['destinatarios']);
    }

    public function test_tipo_desconhecido_retorna_404(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.disparos.salvar', 'tipo_inventado'), [
            'assunto' => 'x',
        ])->assertNotFound();
    }

    public function test_sem_configuracao_salva_vale_o_padrao_do_catalogo(): void
    {
        $this->assertFalse(Disparos::ativo(Disparos::LEMBRETE_AUDIENCIA));
        $this->assertTrue(Disparos::ativo(Disparos::RESUMO_MANHA));
        $this->assertSame(0, DisparoConfiguracao::query()->count());
    }

    public function test_variaveis_sao_trocadas_e_as_que_faltam_viram_vazio(): void
    {
        $texto = Disparos::renderizar('Olá, {nome}. {tipo} em {data} às {hora}. {detalhe}', [
            'nome' => 'Ana', 'tipo' => 'audiência', 'data' => '03/11/2026', 'hora' => '10:00',
        ]);

        $this->assertSame('Olá, Ana. audiência em 03/11/2026 às 10:00.', $texto);
    }
}
