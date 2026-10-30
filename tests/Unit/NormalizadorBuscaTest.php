<?php

namespace Tests\Unit;

use App\Support\NormalizadorBusca;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalizadorBuscaTest extends TestCase
{
    /**
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    public static function textos(): array
    {
        return [
            'exemplo da especificação' => ['Tomás  Ieker', 'tomas ieker'],
            'acentos, cedilha e til' => ['JOÃO da Conceição Araújo', 'joao da conceicao araujo'],
            'espaços nas pontas e no meio' => ["  Maria \t das\n  Dores  ", 'maria das dores'],
            'texto já normalizado' => ['tomas ieker', 'tomas ieker'],
            'números e pontuação' => ['Processo nº 0001234-56.2026', 'processo no 0001234-56.2026'],
            'vazio' => ['', ''],
            'nulo' => [null, null],
        ];
    }

    #[DataProvider('textos')]
    public function test_normaliza_texto_para_busca(?string $entrada, ?string $esperado): void
    {
        $this->assertSame($esperado, NormalizadorBusca::normalizar($entrada));
    }
}
