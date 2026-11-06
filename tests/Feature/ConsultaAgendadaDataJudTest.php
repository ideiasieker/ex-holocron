<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Enums\TipoProcesso;
use App\Jobs\SincronizarProcessoDataJud;
use App\Models\Processo;
use App\Models\ProcessoMonitorado;
use App\Models\User;
use App\Services\AndamentosDataJud;
use App\Services\ConsultaAgendadaDataJud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaAgendadaDataJudTest extends TestCase
{
    use RefreshDatabase;

    private const CNJ = '00012347220248190001';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-04 10:00', 'America/Sao_Paulo'));
        config(['services.datajud.chave' => 'chave-de-teste', 'services.datajud.url' => 'https://datajud.teste']);
    }

    /** Agenda sem a pausa entre consultas, para o teste não esperar. */
    private function agenda(): ConsultaAgendadaDataJud
    {
        return new class(app(AndamentosDataJud::class)) extends ConsultaAgendadaDataJud
        {
            protected function pausar(): void {}
        };
    }

    private function agoraDeNoite(): Carbon
    {
        return Carbon::parse('2026-11-04 23:00', 'America/Sao_Paulo');
    }

    private function processoComCnj(): Processo
    {
        $processo = Processo::factory()->create();
        $processo->update(['numero_cnj' => self::CNJ]);

        return $processo;
    }

    private function monitorar(Processo $processo, bool $ativo = true, ?Carbon $proxima = null): ProcessoMonitorado
    {
        return ProcessoMonitorado::query()->updateOrCreate(
            ['processo_id' => $processo->id],
            ['fonte' => FontePublicacao::Datajud, 'ativo' => $ativo, 'proxima_consulta_em' => $proxima],
        );
    }

    private function respostaComMovimentos(): array
    {
        return ['hits' => ['hits' => [['_source' => ['numeroProcesso' => self::CNJ, 'movimentos' => [
            ['codigo' => 26, 'nome' => 'Distribuição', 'dataHora' => '20240115103000'],
        ]]]]]];
    }

    public function test_fora_da_janela_das_18h_as_6h_nao_faz_nenhuma_requisicao(): void
    {
        Bus::fake([SincronizarProcessoDataJud::class]);
        Http::fake(['datajud.teste/*' => Http::response($this->respostaComMovimentos())]);
        $processo = $this->processoComCnj();
        $this->monitorar($processo, true, Carbon::parse('2026-11-04 10:00', 'America/Sao_Paulo')->subHour());

        $resultado = $this->agenda()->executar(Carbon::parse('2026-11-04 12:00', 'America/Sao_Paulo'));

        $this->assertSame(0, $resultado['consultados']);
        Http::assertNothingSent();
    }

    public function test_consulta_o_devido_e_reagenda_entre_2_e_3_dias_dentro_da_janela(): void
    {
        Http::fake(['datajud.teste/*' => Http::response($this->respostaComMovimentos())]);
        $agora = $this->agoraDeNoite();
        $processo = $this->processoComCnj();
        $this->monitorar($processo, true, $agora->copy()->subMinute());

        $resultado = $this->agenda()->executar($agora);

        $this->assertSame(1, $resultado['consultados']);
        $monitorado = ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole();
        $this->assertSame($agora->toDateTimeString(), $monitorado->ultima_consulta_em->setTimezone('America/Sao_Paulo')->toDateTimeString());
        $proxima = $monitorado->proxima_consulta_em->copy()->setTimezone('America/Sao_Paulo');
        $this->assertTrue($proxima->hour >= 18 || $proxima->hour < 6, 'próxima consulta fora da janela: '.$proxima);
        // Dia sorteado (2 ou 3 dias) + janela que começa às 18h e vai até as 6h do dia seguinte.
        $menor = $agora->copy()->setTimezone('America/Sao_Paulo')->startOfDay()->addDays(2)->addHours(18);
        $maior = $agora->copy()->setTimezone('America/Sao_Paulo')->startOfDay()->addDays(3)->addHours(30);
        $this->assertTrue($proxima->gte($menor) && $proxima->lte($maior), 'próxima consulta fora da janela de 2 a 3 dias: '.$proxima);
    }

    public function test_limita_a_dez_processos_por_rodada(): void
    {
        $agora = $this->agoraDeNoite();
        foreach (Processo::factory()->count(12)->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]) as $processo) {
            $this->monitorar($processo, true, $agora->copy()->subMinute());
        }

        $resultado = $this->agenda()->executar($agora);

        // Sem número CNJ cada processo falha sem chamar o DataJud, mas ainda conta na rodada.
        $this->assertSame(10, $resultado['falhas']);
        $this->assertSame(2, ProcessoMonitorado::query()->where('proxima_consulta_em', '<=', $agora)->count());
    }

    public function test_limite_de_requisicoes_do_datajud_para_a_rodada_na_hora(): void
    {
        Http::fake(['datajud.teste/*' => Http::response([], 429)]);
        $agora = $this->agoraDeNoite();
        $this->monitorar($this->processoComCnj(), true, $agora->copy()->subMinute());
        $this->monitorar(Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]), true, $agora->copy()->subMinutes(2));

        $resultado = $this->agenda()->executar($agora);

        $this->assertTrue($resultado['bloqueado']);
        Http::assertSentCount(1);
    }

    public function test_falha_de_um_processo_so_reagenda_esse_processo_para_o_dia_seguinte(): void
    {
        $agora = $this->agoraDeNoite();
        $processo = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        $this->monitorar($processo, true, $agora->copy()->subMinute());

        $resultado = $this->agenda()->executar($agora);

        $this->assertSame(1, $resultado['falhas']);
        $monitorado = ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole();
        $this->assertSame(1, $monitorado->falhas_seguidas);
        $this->assertNotNull($monitorado->ultimo_erro);
        // Dia seguinte, dentro da janela: no mínimo 19h depois (23h de hoje até 18h de amanhã).
        $this->assertTrue($monitorado->proxima_consulta_em->gte($agora->copy()->addHours(19)));
        $this->assertTrue($monitorado->proxima_consulta_em->lte($agora->copy()->addDays(2)));
    }

    public function test_processo_desvinculado_nao_e_consultado(): void
    {
        Bus::fake([SincronizarProcessoDataJud::class]);
        Http::fake(['datajud.teste/*' => Http::response($this->respostaComMovimentos())]);
        $agora = $this->agoraDeNoite();
        $this->monitorar($this->processoComCnj(), false, $agora->copy()->subMinute());

        $resultado = $this->agenda()->executar($agora);

        $this->assertSame(0, $resultado['consultados']);
        Http::assertNothingSent();
    }

    public function test_administrador_desvincula_e_vincula_pelo_botao_da_ficha(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $processo = $this->processoComCnj();
        $this->monitorar($processo, true, now()->addDay());

        $this->actingAs($administrador)->post(route('processos.monitoramento', $processo), ['vinculado' => '0'])->assertRedirect();
        $this->assertFalse(ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole()->ativo);

        $this->actingAs($administrador)->post(route('processos.monitoramento', $processo), ['vinculado' => '1'])->assertRedirect();
        $monitorado = ProcessoMonitorado::query()->where('processo_id', $processo->id)->sole();
        $this->assertTrue($monitorado->ativo);
        $this->assertNull($monitorado->proxima_consulta_em);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
