<?php

namespace Tests\Feature;

use App\Models\Contato;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatosDuplicadosComandoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_cadastros_repetidos_sem_alterar_nada(): void
    {
        $primeiro = Contato::factory()->create(['nome' => 'Maria Souza', 'codigo_pasta' => 'N181']);
        $segundo = Contato::factory()->create(['nome' => 'MARIA  SOUZA', 'codigo_pasta' => 'N182']);
        Contato::factory()->create(['nome' => 'João Lima', 'codigo_pasta' => 'N183']);

        $this->artisan('contatos:duplicados')
            ->expectsOutputToContain('N181')
            ->expectsOutputToContain('N182')
            ->doesntExpectOutputToContain('N183')
            ->assertSuccessful();

        $this->assertNotNull($primeiro->fresh());
        $this->assertNotNull($segundo->fresh());
    }

    public function test_sem_repetidos_avisa_e_sai_com_sucesso(): void
    {
        Contato::factory()->create(['nome' => 'Ana Dias']);

        $this->artisan('contatos:duplicados')->expectsOutput('Nenhum cliente cadastrado mais de uma vez.')->assertSuccessful();
    }
}
