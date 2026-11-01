<?php

namespace Tests\Feature;

use App\Services\DataJud;
use App\Support\AliasDataJud;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DataJudTest extends TestCase
{
    public function test_alias_sai_do_segmento_e_do_tribunal_do_numero_cnj(): void
    {
        $this->assertSame('tjrj', AliasDataJud::para('0007584-16.2017.8.19.0068'));
        $this->assertSame('tjsp', AliasDataJud::para('0001234-56.2024.8.26.0100'));
        $this->assertSame('trf3', AliasDataJud::para('0001234-56.2024.4.03.6100'));
        $this->assertSame('trt2', AliasDataJud::para('0001234-56.2024.5.02.0001'));
        $this->assertSame('tst', AliasDataJud::para('0001234-56.2024.5.00.0001'));
        $this->assertSame('stj', AliasDataJud::para('0001234-56.2024.3.00.0001'));
        $this->assertSame('tre-rj', AliasDataJud::para('0001234-56.2024.6.19.0001'));
        $this->assertSame('tjmmg', AliasDataJud::para('0001234-56.2024.9.13.0001'));
    }

    public function test_numero_fora_dos_segmentos_conhecidos_nao_tem_alias(): void
    {
        $this->assertNull(AliasDataJud::para('0001234-56.2024.1.00.0001'));
        $this->assertNull(AliasDataJud::para('123'));
    }

    public function test_consulta_envia_a_chave_no_cabecalho_e_devolve_o_processo(): void
    {
        config(['services.datajud.chave' => 'chave-de-teste', 'services.datajud.url' => 'https://datajud.teste']);
        Http::fake(['datajud.teste/*' => Http::response(['hits' => ['hits' => [['_source' => ['numeroProcesso' => '00012345620248190001', 'movimentos' => []]]]]])]);

        $processo = app(DataJud::class)->processo('0001234-56.2024.8.19.0001');

        $this->assertSame('00012345620248190001', $processo['numeroProcesso']);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/api_publica_tjrj/_search')
            && $req->header('Authorization')[0] === 'APIKey chave-de-teste'
            && $req->data()['query']['match']['numeroProcesso'] === '00012345620248190001');
    }

    public function test_processo_que_nao_existe_devolve_nulo(): void
    {
        config(['services.datajud.chave' => 'chave-de-teste', 'services.datajud.url' => 'https://datajud.teste']);
        Http::fake(['datajud.teste/*' => Http::response(['hits' => ['hits' => []]])]);

        $this->assertNull(app(DataJud::class)->processo('0001234-56.2024.8.19.0001'));
    }

    public function test_sem_chave_configurada_avisa_antes_de_chamar(): void
    {
        config(['services.datajud.chave' => null]);
        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DATAJUD_API_KEY');

        try {
            app(DataJud::class)->processo('0001234-56.2024.8.19.0001');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_chave_recusada_pelo_servidor_e_avisada(): void
    {
        config(['services.datajud.chave' => 'errada', 'services.datajud.url' => 'https://datajud.teste']);
        Http::fake(['datajud.teste/*' => Http::response([], 401)]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('recusou a chave');

        app(DataJud::class)->processo('0001234-56.2024.8.19.0001');
    }
}
