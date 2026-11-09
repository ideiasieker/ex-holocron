<?php

namespace Tests\Feature;

use App\Services\PreenchimentoDocumento;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Writer\Word2007;
use Tests\TestCase;
use ZipArchive;

class AssinaturaNoDocumentoTest extends TestCase
{
    /** PNG 1x1 transparente (bytes válidos de imagem). */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function test_assinatura_png_entra_no_docx_onde_o_modelo_tem_a_etiqueta(): void
    {
        Storage::fake('local');
        $caminhoPng = Storage::disk('local')->path('assinaturas/teste.png');
        Storage::disk('local')->put('assinaturas/teste.png', base64_decode(self::PNG));

        $phpWord = new PhpWord;
        $phpWord->addSection()->addText('Advogado: ${assinatura.advogado}');
        $modelo = tempnam(sys_get_temp_dir(), 'modelo').'.docx';
        (new Word2007($phpWord))->save($modelo);

        $docx = app(PreenchimentoDocumento::class)->preencher(
            (string) file_get_contents($modelo),
            [],
            [],
            ['assinatura.advogado' => $caminhoPng, 'assinatura.testemunha1' => $caminhoPng],
        );

        $arquivo = tempnam(sys_get_temp_dir(), 'saida').'.docx';
        file_put_contents($arquivo, $docx);
        $zip = new ZipArchive;
        $zip->open($arquivo);

        $midias = array_filter(range(0, $zip->numFiles - 1), fn (int $i): bool => str_starts_with($zip->getNameIndex($i), 'word/media/'));
        $texto = $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertNotEmpty($midias, 'A assinatura deveria estar no .docx como imagem.');
        $this->assertStringNotContainsString('${assinatura.advogado}', (string) $texto);
    }
}
