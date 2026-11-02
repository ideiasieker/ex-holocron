<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Lancamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatorioExportacaoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
    }

    public function test_exporta_excel(): void
    {
        Lancamento::factory()->create(['descricao' => 'Honorário teste', 'honorario' => true]);

        $resposta = $this->actingAs($this->admin())->get(route('relatorios.show', ['honorarios', 'formato' => 'xlsx']))->assertOk();

        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', (string) $resposta->headers->get('Content-Disposition'));
    }

    public function test_exporta_pdf(): void
    {
        Lancamento::factory()->create(['descricao' => 'Honorário teste', 'honorario' => true]);

        $resposta = $this->actingAs($this->admin())->get(route('relatorios.show', ['honorarios', 'formato' => 'pdf']))->assertOk();

        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', (string) $resposta->getContent());
    }

    public function test_exporta_word(): void
    {
        Lancamento::factory()->create(['descricao' => 'Honorário teste', 'honorario' => true]);

        $resposta = $this->actingAs($this->admin())->get(route('relatorios.show', ['honorarios', 'formato' => 'docx']))->assertOk();

        $this->assertStringContainsString('.docx', (string) $resposta->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('PK', (string) $resposta->streamedContent());
    }

    public function test_versao_para_impressao_abre_a_caixa_de_impressao(): void
    {
        Lancamento::factory()->create(['descricao' => 'Honorário teste', 'honorario' => true]);

        $this->actingAs($this->admin())->get(route('relatorios.show', ['honorarios', 'formato' => 'imprimir']))
            ->assertOk()
            ->assertSee('window.print()', false)
            ->assertSee('Honorário teste');
    }
}
