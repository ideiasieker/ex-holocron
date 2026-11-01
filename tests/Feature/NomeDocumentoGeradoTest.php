<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Services\GeracaoDocumento;
use Tests\TestCase;

class NomeDocumentoGeradoTest extends TestCase
{
    public function test_nome_do_contrato_e_da_procuracao_seguem_o_padrao(): void
    {
        $cliente = Contato::factory()->make(['nome' => 'Maria Teste', 'codigo_pasta' => 'N181']);
        $contrato = (new Contrato)->setRelation('contato', $cliente);
        $geracao = app(GeracaoDocumento::class);

        $contrato->tipo = 'contrato';
        $this->assertSame('Contrato de Prestação de Serviços - Maria Teste - N181', $geracao->nomeBase($contrato));

        $contrato->tipo = 'procuracao';
        $this->assertSame('Procuração - Maria Teste - N181', $geracao->nomeBase($contrato));
    }
}
