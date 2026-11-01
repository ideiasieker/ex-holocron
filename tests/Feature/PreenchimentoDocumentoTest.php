<?php

namespace Tests\Feature;

use App\Services\PreenchimentoDocumento;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;
use ZipArchive;

class PreenchimentoDocumentoTest extends TestCase
{
    public function test_preenche_campos_e_repete_a_linha_da_tabela_de_pagamento(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Extensão zip ausente neste PHP (o servidor tem).');
        }

        $word = new PhpWord;
        $secao = $word->addSection();
        $secao->addText('Cliente: ${cliente.nome}');
        $tabela = $secao->addTable();
        $tabela->addRow();
        $tabela->addCell(3000)->addText('${parc_numero}');
        $tabela->addCell(3000)->addText('${parc_descricao}');
        $tabela->addCell(3000)->addText('${parc_valor}');

        $temporario = tempnam(sys_get_temp_dir(), 'modelo').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($temporario);

        $conteudo = (new PreenchimentoDocumento)->preencher(
            (string) file_get_contents($temporario),
            ['cliente.nome' => 'Maria Teste'],
            [
                ['parc_numero' => 'Parcela 1/2', 'parc_descricao' => 'Mês 1 após a assinatura', 'parc_valor' => 'R$ 500,00'],
                ['parc_numero' => 'Parcela 2/2', 'parc_descricao' => 'Mês 2 após a assinatura', 'parc_valor' => 'R$ 500,00'],
            ],
        );
        @unlink($temporario);

        $arquivo = tempnam(sys_get_temp_dir(), 'saida').'.docx';
        file_put_contents($arquivo, $conteudo);
        $zip = new ZipArchive;
        $zip->open($arquivo);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($arquivo);

        $this->assertStringContainsString('Maria Teste', $xml);
        $this->assertStringContainsString('Parcela 1/2', $xml);
        $this->assertStringContainsString('Parcela 2/2', $xml);
        $this->assertStringNotContainsString('${', $xml);
    }
}
