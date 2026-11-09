<?php

return [
    /*
     * Onde a assinatura entra: "docx" (imagem no .docx, antes da conversão, experimento A) ou
     * "pdf" (carimbo sobre o PDF gerado, experimento B). Só um por vez, para não duplicar.
     */
    'modo' => env('ASSINATURAS_MODO', 'docx'),

    /*
     * Posição do carimbo no PDF, em milímetros a partir do canto superior esquerdo da última página (A4).
     */
    'carimbos' => [
        'assinatura.advogado' => ['x' => 25, 'y' => 235, 'largura' => 50],
        'assinatura.testemunha1' => ['x' => 85, 'y' => 235, 'largura' => 50],
        'assinatura.testemunha2' => ['x' => 145, 'y' => 235, 'largura' => 50],
    ],
];
