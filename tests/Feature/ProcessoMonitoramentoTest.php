<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Enums\Perfil;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\ProcessoMonitorado;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoMonitoramentoTest extends TestCase
{
    use RefreshDatabase;

    private const CNJ = '0001234-04.2026.8.19.0001';

    public function test_processo_judicial_com_cnj_entra_no_monitoramento_datajud(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $cliente = Contato::factory()->create(['nome' => 'Cliente de Teste']);

        $processo = app(FluxoJuridico::class)->abrirProcesso($cliente, [
            'tipo' => TipoProcesso::Judicial,
            'numero_cnj' => self::CNJ,
            'area_id' => Area::factory()->create()->id,
            'objeto' => 'Ação de teste.',
        ], [$advogado->id => ['papel' => 'Responsável']]);

        $monitorado = ProcessoMonitorado::query()->where('processo_id', $processo->id)->firstOrFail();
        $this->assertSame(FontePublicacao::Datajud, $monitorado->fonte);
        $this->assertTrue($monitorado->ativo);
    }

    public function test_processo_extrajudicial_sem_cnj_nao_entra_no_monitoramento(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $cliente = Contato::factory()->create(['nome' => 'Cliente de Teste']);

        $processo = app(FluxoJuridico::class)->abrirProcesso($cliente, [
            'tipo' => TipoProcesso::Extrajudicial,
            'area_id' => Area::factory()->create()->id,
            'objeto' => 'Notificação extrajudicial.',
        ], [$advogado->id => ['papel' => 'Responsável']]);

        $this->assertFalse(ProcessoMonitorado::query()->where('processo_id', $processo->id)->exists());
        $this->assertSame(0, Processo::query()->whereNotNull('numero_cnj')->count());
    }
}
