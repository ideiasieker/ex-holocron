<?php

namespace Tests\Feature;

use App\Enums\SituacaoPublicacao;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicacaoNavegacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tratar_abre_a_proxima_nao_tratada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atual = Publicacao::factory()->create(['processo_id' => Processo::factory()->create()->id, 'situacao' => SituacaoPublicacao::NaoTratada, 'data_disponibilizacao' => '2026-11-05']);
        $proxima = Publicacao::factory()->create(['situacao' => SituacaoPublicacao::NaoTratada, 'data_disponibilizacao' => '2026-11-04']);

        $this->actingAs($admin)->post(route('publicacoes.tratar', $atual), ['sem_acao' => '1'])
            ->assertRedirect(route('publicacoes.show', $proxima));
    }

    public function test_arquivar_sem_outra_nao_tratada_volta_a_lista(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $atual = Publicacao::factory()->create(['situacao' => SituacaoPublicacao::NaoTratada]);

        $this->actingAs($admin)->post(route('publicacoes.descartar', $atual))
            ->assertRedirect(route('publicacoes.index'));
    }

    public function test_leitura_mostra_anterior_e_proxima(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $recente = Publicacao::factory()->create(['data_disponibilizacao' => '2026-11-05']);
        $meio = Publicacao::factory()->create(['data_disponibilizacao' => '2026-11-04']);
        $antiga = Publicacao::factory()->create(['data_disponibilizacao' => '2026-11-03']);

        $this->actingAs($admin)->get(route('publicacoes.show', $meio))
            ->assertOk()
            ->assertSee(route('publicacoes.show', $recente), false)
            ->assertSee(route('publicacoes.show', $antiga), false);
    }
}
