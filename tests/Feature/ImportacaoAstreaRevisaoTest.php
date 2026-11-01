<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\ImportacaoExterna;
use App\Models\RevisaoImportacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportacaoAstreaRevisaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_revisa_e_aprova_registros_importados(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contato = Contato::factory()->create(['nome' => 'Contato Importado']);
        ImportacaoExterna::query()->create([
            'origem' => 'astrea', 'entidade' => 'contato', 'codigo_externo' => 'C1',
            'referencia_type' => $contato->getMorphClass(), 'referencia_id' => $contato->id,
        ]);

        $this->actingAs($admin)->get(route('configuracoes.importacao-astrea.index'))
            ->assertOk()->assertSee('Contato Importado')->assertSee('Pendente');

        $revisao = RevisaoImportacao::query()->sole();
        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.aprovar', $revisao))->assertRedirect();
        $this->assertSame(RevisaoImportacao::APROVADO, $revisao->fresh()->status);
        $this->assertSame($admin->id, $revisao->fresh()->aprovado_por);

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.revisar', $revisao), ['observacao' => 'Conferir telefone'])->assertRedirect();
        $this->assertSame(RevisaoImportacao::REVISAR, $revisao->fresh()->status);
    }

    public function test_quem_nao_e_administrador_nao_revisa(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]);

        $this->actingAs($advogado)->get(route('configuracoes.importacao-astrea.index'))->assertForbidden();
    }
}
