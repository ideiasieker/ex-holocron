<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoProcesso;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_novo_cadastro_de_processo_exige_area_mas_processo_importado_nao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create(['area_id' => null]);

        $this->actingAs($advogado)->post(route('processos.store'), ['tipo' => 'extrajudicial', 'objeto' => 'Sem área'])
            ->assertSessionHasErrors('area_id');

        $this->assertNull($processo->refresh()->area_id);
    }
}
