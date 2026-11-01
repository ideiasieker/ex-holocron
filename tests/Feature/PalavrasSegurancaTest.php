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

    public function test_palavra_e_do_cliente_e_nao_muda_entre_contratos(): void
    {
        $ana = Contato::factory()->create();
        $bruno = Contato::factory()->create();

        $daAna = PalavrasSeguranca::paraContato($ana);
        $mesmaDaAna = PalavrasSeguranca::paraContato($ana);
        $doBruno = PalavrasSeguranca::paraContato($bruno);

        $this->assertNotNull($daAna);
        $this->assertSame($daAna->id, $mesmaDaAna->id);
        $this->assertNotSame($daAna->palavra, $doBruno->palavra);
        $this->assertSame($daAna->id, PalavrasSeguranca::doContato($ana)->id);
        $this->assertSame(1, PalavraSeguranca::query()->where('usada_para_tipo', $ana->getMorphClass())->where('usada_para_id', $ana->id)->count());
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

    public function test_migracao_passa_palavra_do_contrato_para_o_cliente_so_com_confirmacao(): void
    {
        $contato = Contato::factory()->create();
        $contrato = $this->contratoDe($contato);
        $palavra = PalavraSeguranca::query()->create(['palavra' => 'palavra-antiga', 'categoria' => 'teste', 'lote' => 1, 'usada_para_tipo' => $contrato->getMorphClass(), 'usada_para_id' => $contrato->id, 'usada_em' => now()]);

        $this->artisan('palavras:migrar-clientes')->assertSuccessful();
        $this->assertSame($contrato->getMorphClass(), $palavra->fresh()->usada_para_tipo);

        $this->artisan('palavras:migrar-clientes', ['--confirmar' => true])->assertSuccessful();
        $this->assertSame($contato->id, $palavra->fresh()->usada_para_id);
        $this->assertSame($palavra->id, PalavrasSeguranca::doContato($contato)->id);
    }
}
