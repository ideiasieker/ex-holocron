<?php

namespace Tests\Feature;

use App\Support\MapaLocal;
use Tests\TestCase;

class MapaLocalTest extends TestCase
{
    public function test_link_do_google_com_com_coordenadas_gera_mapa_centralizado(): void
    {
        $link = 'https://www.google.com/maps/place/Forum+Central+RJ/@-22.9068,-43.1729,17z';

        $mapa = MapaLocal::de($link);

        $this->assertSame($link, $mapa['link']);
        $this->assertSame('https://www.google.com/maps?q=-22.9068%2C-43.1729&output=embed', $mapa['embed']);
    }

    public function test_link_sem_coordenadas_usa_o_nome_do_lugar_no_mapa(): void
    {
        $mapa = MapaLocal::de('https://www.google.com/maps/place/F%C3%B3rum+Central');

        $this->assertStringContainsString('q=F%C3%B3rum%20Central', $mapa['embed']);
    }

    public function test_link_encurtado_fica_so_com_o_link(): void
    {
        $mapa = MapaLocal::de('https://maps.app.goo.gl/abc123');

        $this->assertSame('https://maps.app.goo.gl/abc123', $mapa['link']);
        $this->assertNull($mapa['embed']);
    }

    public function test_texto_comum_nao_vira_link_nem_mapa(): void
    {
        $this->assertNull(MapaLocal::de('Sala 3, 2º andar'));
        $this->assertSame('Sala 3', MapaLocal::html('Sala 3'));
    }

    public function test_html_do_local_tem_link_e_mapa_incorporado(): void
    {
        $html = MapaLocal::html('https://www.google.com/maps/place/Forum/@-22.9,-43.1,17z');

        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('<iframe', $html);
        $this->assertStringContainsString('output=embed', $html);
    }
}
