<?php

namespace Tests\Feature;

use App\Enums\FontePublicacao;
use App\Enums\TipoProcesso;
use App\Models\Andamento;
use App\Models\Processo;
use App\Models\User;
use App\Services\AndamentosDataJud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use LogicException;
use Tests\TestCase;

class AndamentosDataJudTest extends TestCase
{
    use RefreshDatabase;

    private Processo $processo;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.datajud.chave' => 'chave-de-teste', 'services.datajud.url' => 'https://datajud.teste']);

        $this->processo = Processo::factory()->create();
        $this->processo->update(['numero_cnj' => '00012347220248190001']);

        $movimentos = [
            ['codigo' => 26, 'nome' => 'Distribuição', 'dataHora' => '20240115103000'],
            ['codigo' => 85, 'nome' => 'Juntada de petição', 'dataHora' => '2024-02-01T09:00:00.000Z'],
        ];
        $processoNaBase = ['numeroProcesso' => '00012347220248190001', 'movimentos' => $movimentos];

        Http::fake(['datajud.teste/*' => Http::response(['hits' => ['hits' => [['_source' => $processoNaBase]]]])]);
    }

    public function test_movimentacoes_viram_andamentos_do_datajud(): void
    {
        $quantidade = app(AndamentosDataJud::class)->sincronizar($this->processo);

        $this->assertSame(2, $quantidade);
        $distribuicao = Andamento::query()->where('codigo_movimento', '26')->sole();
        $this->assertSame('Distribuição', $distribuicao->descricao);
        $this->assertSame(FontePublicacao::Datajud, $distribuicao->fonte);
        $this->assertSame('2024-01-15 10:30', $distribuicao->data->format('Y-m-d H:i'));
    }

    public function test_sincronizar_de_novo_nao_duplica(): void
    {
        $sincronizador = app(AndamentosDataJud::class);
        $sincronizador->sincronizar($this->processo);
        $sincronizador->sincronizar($this->processo);

        $this->assertSame(2, Andamento::query()->where('processo_id', $this->processo->id)->count());
    }

    public function test_processo_sem_numero_cnj_nao_consulta(): void
    {
        $sem = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        Http::fake();

        $this->expectException(LogicException::class);

        try {
            app(AndamentosDataJud::class)->sincronizar($sem);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_botao_da_linha_do_tempo_grava_os_andamentos(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('processos.datajud', $this->processo))
            ->assertRedirect();

        $this->assertSame(2, Andamento::query()->where('processo_id', $this->processo->id)->count());
    }

    public function test_tela_do_processo_mostra_o_botao_do_datajud_para_quem_pode_editar(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route('processos.show', $this->processo))
            ->assertOk()
            ->assertSee('Atualizar pelo DataJud');
    }
}
