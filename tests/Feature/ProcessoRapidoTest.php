<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use App\Support\NumeroCnj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoRapidoTest extends TestCase
{
    use RefreshDatabase;

    private function cnjTjrj(): string
    {
        $resto = '20238190068';

        return '0805514'.NumeroCnj::digitoVerificador('080551400'.$resto).$resto;
    }

    private function dados(User $usuario, array $extra = []): array
    {
        return array_merge([
            'titulo' => 'MARCIO x TOMAS',
            'numero' => $this->cnjTjrj(),
            'tribunal' => 'TJRJ',
            'instancia' => '1grau',
            'cliente' => 'Maria Teste',
            'responsaveis' => [$usuario->id],
            'ir_para_ficha' => '1',
        ], $extra);
    }

    public function test_adiciona_processo_sem_area_com_cliente_existente(): void
    {
        $this->entrarComDoisFatores();
        $usuario = auth()->user();
        $cliente = Contato::factory()->create(['nome' => 'Maria Teste']);

        $this->post(route('processos.adicionar.store'), $this->dados($usuario))->assertRedirect();

        $processo = Processo::query()->sole();
        $this->assertSame('MARCIO x TOMAS', $processo->titulo);
        $this->assertNull($processo->area_id);
        $this->assertSame($this->cnjTjrj(), $processo->numero_cnj);
        $this->assertTrue($processo->contatos()->where('contatos.id', $cliente->id)->exists());
        $this->assertSame(1, Contato::query()->where('nome', 'Maria Teste')->count());
        $this->assertTrue($processo->responsaveis()->where('users.id', $usuario->id)->exists());
    }

    public function test_cria_contato_como_cliente_quando_nao_existe(): void
    {
        $this->entrarComDoisFatores();
        $usuario = auth()->user();

        $this->post(route('processos.adicionar.store'), $this->dados($usuario, ['cliente' => 'Novo Cliente']))->assertRedirect();

        $contato = Contato::query()->where('nome', 'Novo Cliente')->sole();
        $this->assertTrue(Processo::query()->sole()->contatos()->where('contatos.id', $contato->id)->exists());
    }

    public function test_com_dois_contatos_de_mesmo_nome_pede_qual_e_o_cliente(): void
    {
        $this->entrarComDoisFatores();
        $usuario = auth()->user();
        $primeiro = Contato::factory()->create(['nome' => 'Ana Lima', 'cpf_cnpj' => null]);
        $segundo = Contato::factory()->create(['nome' => 'ANA LIMA', 'cpf_cnpj' => '12345678909']);

        $this->post(route('processos.adicionar.store'), $this->dados($usuario, ['cliente' => 'Ana Lima']))
            ->assertRedirect()
            ->assertSessionHasErrors('cliente_codigo');

        $this->assertSame(0, Processo::query()->count());

        $this->post(route('processos.adicionar.store'), $this->dados($usuario, ['cliente' => 'Ana Lima', 'cliente_codigo' => $segundo->codigo_publico]))
            ->assertRedirect();

        $this->assertTrue(Processo::query()->sole()->contatos()->where('contatos.id', $segundo->id)->exists());
        $this->assertFalse(Processo::query()->sole()->contatos()->where('contatos.id', $primeiro->id)->exists());
    }

    public function test_sem_ir_para_ficha_volta_para_a_consulta(): void
    {
        $this->entrarComDoisFatores();
        $usuario = auth()->user();

        $this->post(route('processos.adicionar.store'), $this->dados($usuario, ['ir_para_ficha' => '0']))
            ->assertRedirect(route('processos.consulta'));
    }

    public function test_recusa_numero_invalido(): void
    {
        $this->entrarComDoisFatores();
        $usuario = auth()->user();

        $this->post(route('processos.adicionar.store'), $this->dados($usuario, ['numero' => '123']))
            ->assertSessionHasErrors('numero');

        $this->assertSame(0, Processo::query()->count());
    }
}
