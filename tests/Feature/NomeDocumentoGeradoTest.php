<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Services\GeracaoDocumento;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NomeDocumentoGeradoTest extends TestCase
{
    public function test_nome_do_contrato_e_da_procuracao_seguem_o_padrao_com_data(): void
    {
        $cliente = Contato::factory()->make(['nome' => 'Maria Teste', 'codigo_pasta' => 'N181']);
        $contrato = (new Contrato)->setRelation('contato', $cliente);
        $geracao = app(GeracaoDocumento::class);
        $data = Carbon::parse('2026-11-09');

        $contrato->tipo = 'contrato';
        $this->assertSame('Contrato de Prestação de Serviços Advocatícios - N181 - 09.11.2026', $geracao->nomeBase($contrato, $data));

        $contrato->tipo = 'procuracao';
        $this->assertSame('Procuração - N181 - 09.11.2026', $geracao->nomeBase($contrato, $data));
    }
}
