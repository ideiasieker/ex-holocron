<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\PalavraSeguranca;
use App\Services\PalavrasSeguranca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PalavrasSegurancaTest extends TestCase
{
    use RefreshDatabase;

    private function contratoDe(Contato $contato): Contrato
    {
        return Contrato::query()->create(['contato_id' => $contato->id, 'tipo' => 'contrato', 'situacao' => Contrato::GERADO, 'quantidade_parcelas' => 0]);
    }

    public function test_tema_muda_todo_mes_ate_2027_e_depois_a_cada_trimestre(): void
    {
        $temas = array_keys(config('palavras_seguranca'));

        $janeiro = PalavrasSeguranca::temaDoPeriodo(Carbon::parse('2026-01-15'));
        $fevereiro = PalavrasSeguranca::temaDoPeriodo(Carbon::parse('2026-02-15'));
        $this->assertNotSame($janeiro, $fevereiro);

        $abril = PalavrasSeguranca::temaDoPeriodo(Carbon::parse('2027-04-10'));
        $maio = PalavrasSeguranca::temaDoPeriodo(Carbon::parse('2027-05-10'));
        $this->assertSame($abril, $maio, 'Depois de 2027, o tema vale o trimestre inteiro.');
        $this->assertContains($abril, $temas);
    }

    public function test_cada_reserva_e_uma_palavra_diferente_e_o_contrato_guarda_a_sua(): void
    {
        $contato = Contato::factory()->create();
        $primeiro = $this->contratoDe($contato);
        $segundo = $this->contratoDe($contato);

        $palavraA = PalavrasSeguranca::reservar($primeiro);
        $palavraB = PalavrasSeguranca::reservar($segundo);

        $this->assertNotNull($palavraA);
        $this->assertNotSame($palavraA->palavra, $palavraB->palavra);
        $this->assertSame($palavraA->id, PalavrasSeguranca::doContrato($primeiro)->id);
        $this->assertSame($palavraB->id, PalavrasSeguranca::doContato($contato)->id);
    }

    public function test_palavra_usada_nunca_volta_e_o_lote_nao_repete(): void
    {
        $contato = Contato::factory()->create();
        $tema = PalavrasSeguranca::temaDoPeriodo();

        PalavrasSeguranca::reservar($this->contratoDe($contato));

        $palavras = PalavraSeguranca::query()->pluck('palavra')->all();
        $this->assertSame(count($palavras), count(array_unique($palavras)));
        $this->assertSame(PalavrasSeguranca::TAMANHO_LOTE, PalavraSeguranca::query()->where('categoria', $tema)->count());
    }
}
