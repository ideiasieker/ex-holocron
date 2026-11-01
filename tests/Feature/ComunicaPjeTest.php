<?php

namespace Tests\Feature;

use App\Services\ComunicaPje;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ComunicaPjeTest extends TestCase
{
    private function janela(): array
    {
        return [Carbon::parse('2026-11-02'), Carbon::parse('2026-11-03')];
    }

    public function test_consulta_por_oab_so_com_digitos_e_uf_maiuscula(): void
    {
        Http::fake(['comunicaapi.pje.jus.br/*' => Http::response(['count' => 1, 'items' => [['id' => 10]]])]);

        [$inicio, $fim] = $this->janela();
        $itens = app(ComunicaPje::class)->comunicacoesDaOab('123.456', 'sp', $inicio, $fim);

        $this->assertCount(1, $itens);
        Http::assertSent(function ($req): bool {
            parse_str((string) parse_url($req->url(), PHP_URL_QUERY), $query);

            return $query['numeroOab'] === '123456'
                && $query['ufOab'] === 'SP'
                && $query['dataDisponibilizacaoInicio'] === '2026-11-02'
                && $query['itensPorPagina'] === '50';
        });
    }

    public function test_pagina_ate_juntar_o_total_informado(): void
    {
        Http::fake([
            'comunicaapi.pje.jus.br/*' => Http::sequence()
                ->push(['count' => 3, 'items' => [['id' => 1], ['id' => 2]]])
                ->push(['count' => 3, 'items' => [['id' => 3]]]),
        ]);

        [$inicio, $fim] = $this->janela();
        $itens = app(ComunicaPje::class)->comunicacoesDaOab('123456', 'SP', $inicio, $fim);

        $this->assertSame([1, 2, 3], $itens->pluck('id')->all());
        Http::assertSentCount(2);
    }

    public function test_para_quando_a_pagina_vem_vazia(): void
    {
        Http::fake(['comunicaapi.pje.jus.br/*' => Http::response(['count' => 99, 'items' => []])]);

        [$inicio, $fim] = $this->janela();

        $this->assertCount(0, app(ComunicaPje::class)->comunicacoesDaOab('123456', 'SP', $inicio, $fim));
        Http::assertSentCount(1);
    }

    public function test_403_avisa_que_o_servidor_deve_estar_no_brasil(): void
    {
        Http::fake(['comunicaapi.pje.jus.br/*' => Http::response([], 403)]);

        [$inicio, $fim] = $this->janela();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('servidor está no Brasil');

        app(ComunicaPje::class)->comunicacoesDaOab('123456', 'SP', $inicio, $fim);
    }
}
