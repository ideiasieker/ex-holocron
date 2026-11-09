<?php

namespace App\Services;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Carimba assinaturas PNG sobre a última página de um PDF (experimento B da Fase 5).
 */
final class CarimboAssinaturas
{
    /**
     * @param  string  $pdf  conteúdo do PDF de origem
     * @param  array<string, array{caminho: string, x: float, y: float, largura: float}>  $carimbos
     * @return string conteúdo do PDF com as assinaturas
     */
    public function aplicar(string $pdf, array $carimbos): string
    {
        if ($carimbos === []) {
            return $pdf;
        }

        $documento = new Fpdi;
        $paginas = $documento->setSourceFile(StreamReader::createByString($pdf));

        for ($numero = 1; $numero <= $paginas; $numero++) {
            $modelo = $documento->importPage($numero);
            $tamanho = $documento->getTemplateSize($modelo);
            $documento->AddPage($tamanho['orientation'], [$tamanho['width'], $tamanho['height']]);
            $documento->useTemplate($modelo);

            if ($numero === $paginas) {
                foreach ($carimbos as $carimbo) {
                    if (is_file($carimbo['caminho'])) {
                        $documento->Image($carimbo['caminho'], $carimbo['x'], $carimbo['y'], $carimbo['largura']);
                    }
                }
            }
        }

        return $documento->Output('S');
    }
}
