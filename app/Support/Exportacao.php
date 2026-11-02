<?php

namespace App\Support;

use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportação de qualquer lista ou relatório: CSV, Excel, PDF, Word e versão para impressão.
 * Cada tela informa colunas e linhas já filtradas; o formato vem do parâmetro "formato" da URL.
 */
final class Exportacao
{
    public const FORMATOS = ['csv', 'xlsx', 'pdf', 'docx', 'imprimir'];

    public static function formato(Request $request): ?string
    {
        $formato = $request->query('formato');

        return is_string($formato) && in_array($formato, self::FORMATOS, true) ? $formato : null;
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    public static function responder(string $formato, string $nome, string $titulo, array $colunas, array $linhas, ?string $periodo = null): Response|StreamedResponse|BinaryFileResponse
    {
        return match ($formato) {
            'csv' => self::csv($nome, $colunas, $linhas),
            'xlsx' => self::excel($nome, $colunas, $linhas),
            'pdf' => self::pdf($nome, $titulo, $colunas, $linhas, $periodo),
            'docx' => self::word($nome, $titulo, $colunas, $linhas, $periodo),
            'imprimir' => self::impressao($titulo, $colunas, $linhas, $periodo),
        };
    }

    /**
     * Conteúdo do arquivo em bytes (para guardar, ex.: no OneDrive). Formatos: csv, xlsx, pdf, docx.
     *
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    public static function arquivo(string $formato, string $titulo, array $colunas, array $linhas, ?string $periodo = null): string
    {
        return match ($formato) {
            'csv' => "\xEF\xBB\xBF".implode('', array_map(fn (array $linha): string => self::linhaCsv($linha), [$colunas, ...array_map(fn (array $linha): array => array_map(fn ($valor): string => is_float($valor) ? number_format($valor, 2, ',', '') : (string) $valor, $linha), $linhas)])),
            'xlsx' => self::bytesDoExcel($colunas, $linhas),
            'pdf' => self::bytesDoPdf($titulo, $colunas, $linhas, $periodo),
            'docx' => self::bytesDoWord($titulo, $colunas, $linhas, $periodo),
            default => throw new \InvalidArgumentException("Formato sem gravação: {$formato}"),
        };
    }

    /**
     * @param  list<mixed>  $linha
     */
    private static function linhaCsv(array $linha): string
    {
        $memoria = fopen('php://temp', 'r+');
        fputcsv($memoria, $linha, ';');
        rewind($memoria);

        return (string) stream_get_contents($memoria);
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function bytesDoExcel(array $colunas, array $linhas): string
    {
        $planilha = new Spreadsheet;
        $aba = $planilha->getActiveSheet();
        $aba->fromArray($colunas, null, 'A1');
        $aba->fromArray($linhas, null, 'A2');

        ob_start();
        (new Xlsx($planilha))->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function bytesDoPdf(string $titulo, array $colunas, array $linhas, ?string $periodo): string
    {
        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml(self::html($titulo, $colunas, $linhas, $periodo, false), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function bytesDoWord(string $titulo, array $colunas, array $linhas, ?string $periodo): string
    {
        $arquivo = self::gerarWord($titulo, $colunas, $linhas, $periodo);
        $conteudo = (string) file_get_contents($arquivo);
        @unlink($arquivo);

        return $conteudo;
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function gerarWord(string $titulo, array $colunas, array $linhas, ?string $periodo): string
    {
        $documento = new PhpWord;
        $secao = $documento->addSection();
        $secao->addTitle($titulo, 1);

        if ($periodo !== null) {
            $secao->addText($periodo);
        }

        $tabela = $secao->addTable(['borderSize' => 6, 'borderColor' => 'BBBBBB', 'width' => 5000, 'unit' => 'pct']);
        $tabela->addRow();

        foreach ($colunas as $coluna) {
            $tabela->addCell()->addText($coluna, ['bold' => true]);
        }

        foreach ($linhas as $linha) {
            $tabela->addRow();

            foreach ($linha as $valor) {
                $tabela->addCell()->addText(is_float($valor) ? number_format($valor, 2, ',', '.') : (string) $valor);
            }
        }

        $arquivo = tempnam(sys_get_temp_dir(), 'exportacao');
        IOFactory::createWriter($documento, 'Word2007')->save($arquivo);

        return $arquivo;
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function csv(string $nome, array $colunas, array $linhas): StreamedResponse
    {
        return response()->streamDownload(function () use ($colunas, $linhas): void {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, $colunas, ';');

            foreach ($linhas as $linha) {
                fputcsv($saida, array_map(fn ($valor): string => is_float($valor) ? number_format($valor, 2, ',', '') : (string) $valor, $linha), ';');
            }

            fclose($saida);
        }, $nome.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function excel(string $nome, array $colunas, array $linhas): StreamedResponse
    {
        $planilha = new Spreadsheet;
        $aba = $planilha->getActiveSheet();
        $aba->fromArray($colunas, null, 'A1');
        $aba->fromArray($linhas, null, 'A2');

        return response()->streamDownload(function () use ($planilha): void {
            (new Xlsx($planilha))->save('php://output');
        }, $nome.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function pdf(string $nome, string $titulo, array $colunas, array $linhas, ?string $periodo): Response
    {
        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml(self::html($titulo, $colunas, $linhas, $periodo, false), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$nome.'.pdf"']);
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function word(string $nome, string $titulo, array $colunas, array $linhas, ?string $periodo): BinaryFileResponse
    {
        return response()->download(self::gerarWord($titulo, $colunas, $linhas, $periodo), $nome.'.docx')->deleteFileAfterSend();
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function impressao(string $titulo, array $colunas, array $linhas, ?string $periodo): Response
    {
        return response(self::html($titulo, $colunas, $linhas, $periodo, true));
    }

    /**
     * @param  list<string>  $colunas
     * @param  list<list<mixed>>  $linhas
     */
    private static function html(string $titulo, array $colunas, array $linhas, ?string $periodo, bool $imprimirAoAbrir): string
    {
        return View::make('exportacao.tabela', [
            'titulo' => $titulo,
            'colunas' => $colunas,
            'linhas' => $linhas,
            'periodo' => $periodo,
            'imprimirAoAbrir' => $imprimirAoAbrir,
        ])->render();
    }
}
