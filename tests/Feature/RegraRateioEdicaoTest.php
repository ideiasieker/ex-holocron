<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\RegraRateio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RegraRateioEdicaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_edita_nome_vigencia_e_beneficiarios_da_regra(): void
    {
        Queue::fake();
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $felipe = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $glaucia = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($admin)->post(route('financeiro.regras.store'), [
            'nome' => 'Criminal padrão', 'escopo' => 'global', 'vigencia_inicio' => '2026-01-01',
            'itens' => [['usuario_id' => $felipe->id, 'percentual' => '80'], ['usuario_id' => $glaucia->id, 'percentual' => '20']],
        ])->assertSessionHasNoErrors();
        $regra = RegraRateio::query()->firstOrFail();

        $this->actingAs($admin)->get(route('financeiro.regras.editar', $regra))
            ->assertOk()
            ->assertSee('value="Criminal padrão"', false)
            ->assertSee('value="2026-01-01"', false);

        $this->actingAs($admin)->put(route('financeiro.regras.update', $regra), [
            'nome' => 'Criminal revisada', 'escopo' => 'global', 'vigencia_inicio' => '2026-02-01',
            'itens' => [['usuario_id' => $felipe->id, 'percentual' => '50'], ['usuario_id' => $glaucia->id, 'percentual' => '50']],
        ])->assertSessionHasNoErrors();

        $regra->refresh();
        $this->assertSame('Criminal revisada', $regra->nome);
        $this->assertSame('2026-02-01', $regra->vigencia_inicio->format('Y-m-d'));
        $this->assertSame(['50.00', '50.00'], $regra->itens()->orderBy('id')->get()->map(fn ($item) => number_format((float) $item->percentual, 2, '.', ''))->all());
    }
}
