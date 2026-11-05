<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaAgrupadaPorClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_resultados_saem_em_ordem_de_cliente(): void
    {
        $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        Contato::factory()->create(['nome' => 'Zélia Teste']);
        Contato::factory()->create(['nome' => 'Abel Teste']);

        $html = $this->get(route('busca.resultados', ['q' => 'Teste']))->assertOk()->getContent();

        // O termo vem destacado no meio do nome; por isso a ordem é conferida pela primeira palavra.
        $this->assertNotFalse(strpos($html, 'Abel '));
        $this->assertNotFalse(strpos($html, 'Zélia '));
        $this->assertLessThan(strpos($html, 'Zélia '), strpos($html, 'Abel '));
    }
}
