<?php

namespace Tests\Unit;

use App\Services\Disparos;
use App\Support\HtmlEmail;
use PHPUnit\Framework\TestCase;

class HtmlEmailTest extends TestCase
{
    public function test_mantem_cabecalhos_separador_e_imagem_https(): void
    {
        $html = '<h1>Aviso</h1><p>Texto</p><hr><img src="https://exemplo.test/a.png" alt="Logo" onerror="x()">';

        $limpo = HtmlEmail::sanitizar($html);

        $this->assertStringContainsString('<h1>Aviso</h1>', $limpo);
        $this->assertStringContainsString('<hr>', $limpo);
        $this->assertStringContainsString('src="https://exemplo.test/a.png"', $limpo);
        $this->assertStringNotContainsString('onerror', $limpo);
    }

    public function test_remove_script_e_imagem_sem_https(): void
    {
        $limpo = HtmlEmail::sanitizar('<p>oi</p><script>alert(1)</script><img src="http://inseguro.test/a.png">');

        $this->assertStringNotContainsString('script', $limpo);
        $this->assertStringNotContainsString('<img', $limpo);
        $this->assertStringContainsString('oi', $limpo);
    }

    public function test_link_javascript_perde_o_destino(): void
    {
        $limpo = HtmlEmail::sanitizar('<a href="javascript:alert(1)">clique</a>');

        $this->assertStringNotContainsString('javascript', $limpo);
        $this->assertStringContainsString('clique', $limpo);
    }

    public function test_variaveis_em_html_sao_escapadas(): void
    {
        $html = Disparos::renderizarHtml('<p>Olá, {nome}</p>', ['nome' => '<b>Ana</b> & Cia']);

        $this->assertStringContainsString('&lt;b&gt;Ana&lt;/b&gt; &amp; Cia', $html);
        $this->assertStringNotContainsString('<b>Ana</b>', $html);
    }

    public function test_mantem_alinhamento_cor_tamanho_e_tabela(): void
    {
        $html = '<p style="text-align: center">Centro</p><span style="color: #a0522d; font-size: 20px">Cor</span>'
            .'<table><tbody><tr><th colspan="2">Cabeçalho</th></tr><tr><td>Célula</td></tr></tbody></table>';

        $limpo = HtmlEmail::sanitizar($html);

        $this->assertStringContainsString('text-align: center', $limpo);
        $this->assertStringContainsString('color: #a0522d; font-size: 20px', $limpo);
        $this->assertStringContainsString('<table>', $limpo);
        $this->assertStringContainsString('colspan="2"', $limpo);
    }

    public function test_remove_estilo_fora_da_lista_e_valor_invalido(): void
    {
        $limpo = HtmlEmail::sanitizar('<p style="position: fixed; background: url(x); text-align: left">Texto</p>');

        $this->assertStringNotContainsString('position', $limpo);
        $this->assertStringNotContainsString('background', $limpo);
        $this->assertStringContainsString('text-align: left', $limpo);
    }

    public function test_texto_antigo_sem_tags_vira_texto_escapado(): void
    {
        $html = Disparos::renderizarHtml("Olá, {nome}\nAté logo", ['nome' => 'Ana']);

        $this->assertSame("Olá, Ana<br />\nAté logo", $html);
    }
}
