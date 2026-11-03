<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoProcesso;
use App\Models\Area;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConversaoCasosEmProcessosTest extends TestCase
{
    use RefreshDatabase;

    private function executarMigracaoDeConversao(): void
    {
        $migracao = require database_path('migrations/2026_11_02_120100_converte_casos_em_processos.php');
        $migracao->up();
    }

    public function test_situacao_define_a_etapa_dos_processos_existentes(): void
    {
        $ativo = Processo::factory()->create(['situacao' => SituacaoProcesso::Ativo]);
        $suspenso = Processo::factory()->create(['situacao' => SituacaoProcesso::Suspenso]);
        $arquivado = Processo::factory()->create(['situacao' => SituacaoProcesso::Arquivado]);
        $encerrado = Processo::factory()->create(['situacao' => SituacaoProcesso::Encerrado]);

        $this->executarMigracaoDeConversao();

        $this->assertSame(EtapaProcesso::EmAndamento, $ativo->refresh()->etapa);
        $this->assertSame(EtapaProcesso::EmAndamento, $suspenso->refresh()->etapa);
        $this->assertSame(EtapaProcesso::Concluido, $arquivado->refresh()->etapa);
        $this->assertSame(EtapaProcesso::Concluido, $encerrado->refresh()->etapa);
    }

    public function test_caso_sem_processo_vira_processo_na_etapa_fazer_com_vinculos(): void
    {
        $area = Area::factory()->create();
        $caso = Caso::factory()->create(['descricao' => 'Revisão de contrato', 'area_id' => $area->id]);
        $contato = Contato::factory()->create();
        $qualificacao = DB::table('qualificacoes')->value('id');
        DB::table('caso_contato')->insert(['caso_id' => $caso->id, 'contato_id' => $contato->id, 'qualificacao_id' => $qualificacao, 'polo' => 'ativo', 'principal' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->executarMigracaoDeConversao();

        $processo = Processo::query()->findOrFail($caso->refresh()->processo_id);

        $this->assertSame(EtapaProcesso::Fazer, $processo->etapa);
        $this->assertSame('Revisão de contrato', $processo->objeto);
        $this->assertSame($area->id, $processo->area_id);
        $this->assertNull($processo->numero_cnj);
        $this->assertDatabaseHas('processo_contato', ['processo_id' => $processo->id, 'contato_id' => $contato->id, 'principal' => true]);
    }

    public function test_caso_que_ja_tem_processo_mantem_o_processo_e_preenche_o_objeto_vazio(): void
    {
        $processo = Processo::factory()->create(['objeto' => null, 'situacao' => SituacaoProcesso::Ativo]);
        $caso = Caso::factory()->create(['descricao' => 'Ação de cobrança', 'processo_id' => $processo->id]);

        $this->executarMigracaoDeConversao();

        $this->assertSame('Ação de cobrança', $processo->refresh()->objeto);
        $this->assertSame($processo->id, $caso->refresh()->processo_id);
        $this->assertSame(EtapaProcesso::EmAndamento, $processo->etapa);
        $this->assertSame(1, Processo::query()->count());
    }

    public function test_novo_cadastro_de_processo_exige_area_mas_processo_importado_nao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create(['area_id' => null]);

        $this->actingAs($advogado)->post(route('processos.store'), ['tipo' => 'extrajudicial', 'objeto' => 'Sem área'])
            ->assertSessionHasErrors('area_id');

        $this->assertNull($processo->refresh()->area_id);
    }
}
