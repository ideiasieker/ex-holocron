<?php

namespace App\Services;

use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;

/**
 * Preenche um modelo .docx: troca os campos (${tag}) e repete a linha da tabela de pagamento por parcela.
 * Trabalha só com arquivos temporários no servidor, que são apagados ao final.
 */
class PreenchimentoDocumento
{
    /**
     * @param  array<string, string>  $valores  tag => valor
     * @param  list<array<string, string>>  $linhas  linhas da tabela de pagamento (chave = nome do campo da linha)
     */
    public function preencher(string $modelo, array $valores, array $linhas = [], array $imagens = []): string
    {
        $entrada = $this->arquivoTemporario($modelo);
        $saida = storage_path('app/tmp/'.uniqid('documento_', true).'.docx');

        try {
            $processador = new TemplateProcessor($entrada);

            foreach ($valores as $tag => $valor) {
                $processador->setValue($tag, $valor);
            }

            $variaveis = $processador->getVariables();

            // Assinaturas (PNG): entram só onde o modelo tem a etiqueta, na largura fixa de 5 cm.
            foreach ($imagens as $etiqueta => $caminho) {
                if (in_array($etiqueta, $variaveis, true) && is_file($caminho)) {
                    $processador->setImageValue($etiqueta, ['path' => $caminho, 'width' => 170, 'height' => 60, 'ratio' => true]);
                }
            }
            $primeiraLinha = $linhas[0] ?? [];

            if ($linhas !== [] && $primeiraLinha !== [] && in_array(array_key_first($primeiraLinha), $variaveis, true)) {
                $processador->cloneRow(array_key_first($primeiraLinha), count($linhas));

                foreach ($linhas as $indice => $linha) {
                    foreach ($linha as $campo => $valor) {
                        $processador->setValue($campo.'#'.($indice + 1), $valor);
                    }
                }
            }

            $processador->saveAs($saida);

            return (string) file_get_contents($saida);
        } finally {
            @unlink($entrada);
            @unlink($saida);
        }
    }

    private function arquivoTemporario(string $conteudo): string
    {
        $pasta = storage_path('app/tmp');

        if (! is_dir($pasta) && ! mkdir($pasta, 0775, true) && ! is_dir($pasta)) {
            throw new RuntimeException('Não consegui criar a pasta temporária de documentos.');
        }

        $caminho = $pasta.DIRECTORY_SEPARATOR.uniqid('modelo_', true).'.docx';
        file_put_contents($caminho, $conteudo);

        return $caminho;
    }
}
