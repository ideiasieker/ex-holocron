<?php

namespace Tests\Feature;

use App\Jobs\GravarLogAuditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExportacaoListasTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Telas com lista exportável: cada uma aceita CSV, Excel e a versão para impressão.
     */
    public static function listas(): array
    {
        return [
            'contatos' => ['contatos', 'contatos.index'],
            'clientes' => ['clientes', 'clientes.index'],
            'processos' => ['processos', 'processos.index'],
            'casos' => ['casos', 'casos.index'],
            'atendimentos' => ['atendimentos', 'atendimentos.index'],
            'tarefas' => ['tarefas', 'tarefas.index'],
            'publicações' => ['publicações', 'publicacoes.index'],
            'prazos e audiências' => ['prazos e audiências', 'prazos-audiencias.index'],
            'lançamentos' => ['lançamentos', 'financeiro.lancamentos'],
            'livro caixa' => ['livro caixa', 'financeiro.livro-caixa'],
            'contratos' => ['contratos', 'contratos.index'],
            'usuários' => ['usuários', 'usuarios.index'],
            'notificações' => ['notificações', 'notificacoes.index'],
            'agenda' => ['agenda', 'agenda.index'],
            'timesheet' => ['timesheet', 'timesheet.index'],
        ];
    }

    #[DataProvider('listas')]
    public function test_lista_exporta_em_csv_excel_e_impressao(string $rotulo, string $rota): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->get(route($rota, ['formato' => 'csv']))->assertOk();
        $this->actingAs($administrador)->get(route($rota, ['formato' => 'xlsx']))->assertOk();
        $this->actingAs($administrador)->get(route($rota, ['formato' => 'imprimir']))->assertOk()->assertSee('window.print()', false);
    }

    public function test_csv_de_contatos_mantem_o_separador_e_o_cabecalho(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $csv = $this->actingAs($administrador)->get(route('contatos.index', ['formato' => 'csv']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Nome;', $csv);
    }

    public function test_mensagens_internas_e_emails_exportam_com_auditoria(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        Queue::fake();

        $this->actingAs($administrador)->get(route('mensagens.index', ['formato' => 'xlsx']))->assertOk();
        $this->actingAs($administrador)->get(route('mensagens.index', ['aba' => 'email', 'formato' => 'csv']))->assertOk();

        Queue::assertPushed(GravarLogAuditoria::class, fn (GravarLogAuditoria $job): bool => $job->dados['acao'] === 'exportar' && $job->dados['entidade'] === 'mensagens_email');
    }
}
