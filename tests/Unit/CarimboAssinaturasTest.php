<?php

namespace Tests\Unit;

use App\Services\CarimboAssinaturas;
use FPDF;
use Tests\TestCase;

class CarimboAssinaturasTest extends TestCase
{
    /** PNG 1x1 (bytes válidos). */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function test_carimba_a_assinatura_na_ultima_pagina_sem_alterar_o_numero_de_paginas(): void
    {
        $pdf = new FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Courier', '', 12);
        $pdf->Cell(0, 10, 'Contrato de teste');
        $pdf->AddPage();
        $pdf->Cell(0, 10, 'Segunda página');
        $origem = $pdf->Output('S');

        $png = tempnam(sys_get_temp_dir(), 'assinatura').'.png';
        file_put_contents($png, base64_decode(self::PNG));

        $saida = app(CarimboAssinaturas::class)->aplicar($origem, [
            'assinatura.advogado' => ['caminho' => $png, 'x' => 25, 'y' => 235, 'largura' => 50],
        ]);

        $this->assertStringStartsWith('%PDF', $saida);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page[^s]/', $saida));
        $this->assertGreaterThan(strlen($origem), strlen($saida));
    }
}
