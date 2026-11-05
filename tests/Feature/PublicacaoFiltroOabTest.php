<?php

namespace Tests\Feature;

use App\Enums\TipoOabMonitorada;
use App\Models\OabMonitorada;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicacaoFiltroOabTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesquisa_em_varias_oabs_ao_mesmo_tempo(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();
        $oabA = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Dr. Ana', 'oab_numero' => '111111', 'oab_uf' => 'RJ']);
        $oabB = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Dr. Ana', 'oab_numero' => '222222', 'oab_uf' => 'SP']);
        $oabC = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Outro', 'oab_numero' => '333333', 'oab_uf' => 'MG']);

        $daA = Publicacao::factory()->create(['conteudo' => 'Publicação da OAB A']);
        $daB = Publicacao::factory()->create(['conteudo' => 'Publicação da OAB B']);
        $daC = Publicacao::factory()->create(['conteudo' => 'Publicação da OAB C']);
        $daA->oabs()->attach($oabA->id);
        $daB->oabs()->attach($oabB->id);
        $daC->oabs()->attach($oabC->id);

        $this->actingAs($advogado)
            ->get(route('publicacoes.index', ['situacao' => 'todas', 'oab' => [(string) $oabA->id, (string) $oabB->id]]))
            ->assertOk()
            ->assertSee(route('publicacoes.show', $daA))
            ->assertSee(route('publicacoes.show', $daB))
            ->assertDontSee('Publicação da OAB C');
    }

    public function test_minhas_oabs_combina_com_uma_oab_marcada(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();
        $minha = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Minha', 'oab_numero' => '444444', 'oab_uf' => 'RJ']);
        $outra = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Outra', 'oab_numero' => '555555', 'oab_uf' => 'SP']);
        $minha->destinatarios()->attach($advogado->id);
        $daMinha = Publicacao::factory()->create(['conteudo' => 'Da minha OAB']);
        $daMinha->oabs()->attach($minha->id);
        $daOutra = Publicacao::factory()->create(['conteudo' => 'Da outra OAB']);
        $daOutra->oabs()->attach($outra->id);
        Publicacao::factory()->create(['conteudo' => 'Da minha OAB'])->oabs()->attach($minha->id);

        $this->actingAs($advogado)
            ->get(route('publicacoes.index', ['situacao' => 'todas', 'oab' => ['minhas', (string) $outra->id]]))
            ->assertSee(route('publicacoes.show', $daMinha))
            ->assertSee(route('publicacoes.show', $daOutra));
    }
}
