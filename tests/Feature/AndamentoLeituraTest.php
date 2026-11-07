<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Models\Andamento;
use App\Models\AndamentoLeitura;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Services\TextoDoAndamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AndamentoLeituraTest extends TestCase
{
    use RefreshDatabase;

    public function test_abrir_andamento_marca_como_lido_so_para_quem_abriu(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        $processo->responsaveis()->sync([$ana->id, $bruno->id]);
        $andamento = Andamento::query()->create(['processo_id' => $processo->id, 'data' => now(), 'descricao' => 'Juntada', 'fonte' => FontePublicacao::Datajud]);

        $this->actingAs($ana)->get(route('processos.andamentos.show', [$processo, $andamento]))->assertOk();

        $this->assertTrue(AndamentoLeitura::query()->where('andamento_id', $andamento->id)->where('user_id', $ana->id)->exists());
        $this->assertFalse(AndamentoLeitura::query()->where('user_id', $bruno->id)->exists());
    }

    public function test_sanitizar_remove_script_e_estilo_e_mantem_formatacao(): void
    {
        $html = '<style>p{color:red}</style><p class="x" onclick="alert(1)">Intimação <strong>urgente</strong></p><script>alert(2)</script><table><tr><td style="x">1</td></tr></table>';

        $limpo = TextoDoAndamento::sanitizar($html);

        $this->assertStringNotContainsString('<script', $limpo);
        $this->assertStringNotContainsString('<style', $limpo);
        $this->assertStringNotContainsString('onclick', $limpo);
        $this->assertStringContainsString('<strong>urgente</strong>', $limpo);
        $this->assertStringContainsString('<table>', $limpo);
        $this->assertStringContainsString('<p>Intimação', $limpo);
    }

    public function test_mostra_texto_do_djen_sanitizado_quando_existe_no_mesmo_dia(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        $processo->responsaveis()->sync([$ana->id]);
        $data = Carbon::parse('2026-01-26 09:00:00');
        $andamento = Andamento::query()->create(['processo_id' => $processo->id, 'data' => $data, 'descricao' => 'Despacho', 'fonte' => FontePublicacao::Datajud]);
        Publicacao::query()->create([
            'fonte' => FontePublicacao::Djen, 'tribunal' => 'TJRJ', 'processo_id' => $processo->id,
            'data_disponibilizacao' => '2026-01-26', 'conteudo' => '<p>Texto <b>completo</b></p><script>x</script>',
            'coletado_em' => now(), 'situacao' => SituacaoPublicacao::NaoTratada,
        ]);

        $this->actingAs($ana)->get(route('processos.andamentos.show', [$processo, $andamento]))
            ->assertOk()
            ->assertSee('Texto <b>completo</b>', false)
            ->assertDontSee('<script>x', false);
    }
}
