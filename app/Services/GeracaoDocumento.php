<?php

namespace App\Services;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\DocumentoGerado;
use App\Models\ModeloDocumento;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Support\TagsDocumento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gera o contrato ou a procuração a partir de um modelo: preenche os campos, grava o .docx e o .pdf
 * na pasta "Contratos" do cliente, no OneDrive, e registra o resultado.
 */
class GeracaoDocumento
{
    public function __construct(
        private OneDrive $onedrive,
        private PreenchimentoDocumento $preenchimento,
        private PastasOneDrive $pastas,
        private CarimboAssinaturas $carimbo,
    ) {}

    /**
     * Pasta "Contratos" do cliente. Se faltar, cria as subpastas do cliente a partir da pasta principal
     * (só cria o que falta, D58) e tenta de novo antes de desistir.
     */
    public function pastaDeContratos(Contato $contato, User $autor): string
    {
        $pasta = $this->pastas->pastaDe($contato, PastaOneDrive::CONTRATOS);

        if ($pasta === null && ($principal = $this->pastas->pastaDe($contato)) !== null) {
            $this->pastas->garantirSubpastasDoCliente($contato, ['id' => $principal->item_id], $autor->id);
            $pasta = $this->pastas->pastaDe($contato, PastaOneDrive::CONTRATOS);
        }

        return $pasta?->item_id
            ?? throw new LogicException('A pasta "Contratos" deste cliente não foi encontrada no OneDrive.');
    }

    public function gerar(Contrato $contrato, ModeloDocumento $modelo, User $autor): DocumentoGerado
    {
        $contrato->loadMissing('contato');
        $pastaContratos = $this->pastaDeContratos($contrato->contato, $autor);

        $docx = $this->preenchimento->preencher(
            $this->onedrive->baixar($modelo->item_onedrive_id),
            TagsDocumento::valores($contrato),
            TagsDocumento::linhasDePagamento($contrato),
            $this->imagensDoPreenchimento($contrato),
        );

        $nome = $this->nomeDisponivel($pastaContratos, $this->nomeBase($contrato));

        return DB::transaction(function () use ($contrato, $modelo, $autor, $pastaContratos, $docx, $nome): DocumentoGerado {
            $itemDocx = $this->onedrive->enviarArquivo($pastaContratos, $nome.'.docx', $docx);
            $pdf = $this->pdfComAssinaturas($this->onedrive->pdfDe($itemDocx['id']), $contrato);
            $itemPdf = $this->onedrive->enviarArquivo($pastaContratos, $nome.'.pdf', $pdf);

            $documento = DocumentoGerado::query()->create([
                'contrato_id' => $contrato->id,
                'modelo_id' => $modelo->id,
                'nome' => $nome,
                'docx_item_id' => $itemDocx['id'],
                'pdf_item_id' => $itemPdf['id'],
                'web_url' => $itemDocx['webUrl'] ?? null,
                'gerado_por' => $autor->id,
            ]);

            // A palavra de segurança é do cliente: reservada na primeira geração de contrato dele e nunca se repete.
            if ($contrato->contato !== null) {
                PalavrasSeguranca::paraContato($contrato->contato);
            }

            return $documento;
        });
    }

    /**
     * "Contrato de Prestação de Serviços - Nome do Cliente - Pasta do Cliente" (ou "Procuração - ...").
     */
    public function nomeBase(Contrato $contrato, ?Carbon $data = null): string
    {
        $tipo = $contrato->tipo === 'procuracao' ? 'Procuração' : 'Contrato de Prestação de Serviços Advocatícios';
        $pasta = $contrato->contato->codigo_pasta ?: 'sem pasta';

        return $tipo.' - '.$pasta.' - '.($data ?? now())->format('d.m.Y');
    }

    /**
     * Acrescenta " - 1", " - 2"... quando já existe um arquivo com o mesmo nome na pasta.
     */
    private function nomeDisponivel(string $pastaId, string $base): string
    {
        $nome = $base;
        $numero = 0;

        while ($this->onedrive->filhoPorNome($pastaId, $nome.'.docx') !== null) {
            $numero++;
            $nome = $base.' - '.$numero;
        }

        return $nome;
    }

    /**
     * Declaração avulsa do cliente (hipossuficiência ou residência): sem contrato e sem lançamento.
     * Fica na pasta Documentos do cliente, em .docx e .pdf, com o nome "Declaração ... - PASTA - DD.MM.AAAA".
     */
    public function gerarDeclaracao(Contato $cliente, ModeloDocumento $modelo, User $autor): DocumentoGerado
    {
        $pasta = $this->pastaDeSubpasta($cliente, PastaOneDrive::DOCUMENTOS, $autor);
        $rotulo = $modelo->tipo === 'residencia' ? 'Declaração de Residência' : 'Declaração de Hipossuficiência';
        $pastaCodigo = $cliente->codigo_pasta ?: 'sem pasta';
        $base = $rotulo.' - '.$pastaCodigo.' - '.now()->format('d.m.Y');

        $docx = $this->preenchimento->preencher(
            $this->onedrive->baixar($modelo->item_onedrive_id),
            TagsDocumento::valoresDoCliente($cliente),
            [],
        );

        $nome = $this->nomeDisponivel($pasta, $base);

        return DB::transaction(function () use ($cliente, $modelo, $autor, $pasta, $docx, $nome): DocumentoGerado {
            $itemDocx = $this->onedrive->enviarArquivo($pasta, $nome.'.docx', $docx);
            $itemPdf = $this->onedrive->enviarArquivo($pasta, $nome.'.pdf', $this->onedrive->pdfDe($itemDocx['id']));

            return DocumentoGerado::query()->create([
                'contato_id' => $cliente->id,
                'modelo_id' => $modelo->id,
                'nome' => $nome,
                'docx_item_id' => $itemDocx['id'],
                'pdf_item_id' => $itemPdf['id'],
                'web_url' => $itemDocx['webUrl'] ?? null,
                'gerado_por' => $autor->id,
            ]);
        });
    }

    /**
     * Prévia para conferir antes de gerar: preenche o modelo e grava o .docx e o .pdf com o prefixo "PRÉVIA",
     * na pasta Contratos. Não registra documento gerado; a confirmação renomeia os mesmos arquivos.
     *
     * @return array{nome: string, docx_item_id: string, pdf_item_id: string, pdf_web_url: ?string, pasta: string}
     */
    public function gerarPrevia(Contrato $contrato, ModeloDocumento $modelo, User $autor): array
    {
        $contrato->loadMissing('contato');
        $pasta = $this->pastaDeContratos($contrato->contato, $autor);

        $docx = $this->preenchimento->preencher(
            $this->onedrive->baixar($modelo->item_onedrive_id),
            TagsDocumento::valores($contrato),
            TagsDocumento::linhasDePagamento($contrato),
            $this->imagensDoPreenchimento($contrato),
        );

        $nome = $this->nomeDisponivel($pasta, 'PRÉVIA - '.$this->nomeBase($contrato));
        $itemDocx = $this->onedrive->enviarArquivo($pasta, $nome.'.docx', $docx);
        $itemPdf = $this->onedrive->enviarArquivo($pasta, $nome.'.pdf', $this->pdfComAssinaturas($this->onedrive->pdfDe($itemDocx['id']), $contrato));

        return [
            'nome' => $nome,
            'docx_item_id' => $itemDocx['id'],
            'pdf_item_id' => $itemPdf['id'],
            'pdf_web_url' => $itemPdf['webUrl'] ?? null,
            'pasta' => $pasta,
        ];
    }

    /**
     * Confirma a prévia: os mesmos arquivos ganham o nome final (sem o prefixo "PRÉVIA") e viram documento gerado.
     *
     * @param  array{nome: string, docx_item_id: string, pdf_item_id: string, pdf_web_url: ?string, pasta: string}  $previa
     */
    public function confirmarPrevia(Contrato $contrato, ModeloDocumento $modelo, array $previa, User $autor): DocumentoGerado
    {
        $contrato->loadMissing('contato');
        $nome = $this->nomeDisponivel($previa['pasta'], $this->nomeBase($contrato));
        $itemDocx = $this->onedrive->renomear($previa['docx_item_id'], $nome.'.docx');
        $itemPdf = $this->onedrive->renomear($previa['pdf_item_id'], $nome.'.pdf');

        return DB::transaction(function () use ($contrato, $modelo, $autor, $previa, $nome, $itemDocx): DocumentoGerado {
            $documento = DocumentoGerado::query()->create([
                'contrato_id' => $contrato->id,
                'modelo_id' => $modelo->id,
                'nome' => $nome,
                'docx_item_id' => $previa['docx_item_id'],
                'pdf_item_id' => $previa['pdf_item_id'],
                'web_url' => $itemDocx['webUrl'] ?? null,
                'gerado_por' => $autor->id,
            ]);

            if ($contrato->contato !== null) {
                PalavrasSeguranca::paraContato($contrato->contato);
            }

            return $documento;
        });
    }

    /**
     * Pasta de uma subpasta do cliente (Contratos, Documentos...). Se faltar, cria as que faltam a partir da principal.
     */
    public function pastaDeSubpasta(Contato $contato, string $tipo, User $autor): string
    {
        $pasta = $this->pastas->pastaDe($contato, $tipo);

        if ($pasta === null && ($principal = $this->pastas->pastaDe($contato)) !== null) {
            $this->pastas->garantirSubpastasDoCliente($contato, ['id' => $principal->item_id], $autor->id);
            $pasta = $this->pastas->pastaDe($contato, $tipo);
        }

        return $pasta?->item_id
            ?? throw new LogicException('A pasta deste cliente não foi encontrada no OneDrive.');
    }

    /**
     * Assinaturas no .docx (experimento A), só quando o modo é "docx".
     *
     * @return array<string, string>
     */
    private function imagensDoPreenchimento(Contrato $contrato): array
    {
        return config('assinaturas.modo') === 'docx' ? TagsDocumento::imagensDoContrato($contrato) : [];
    }

    /**
     * Carimba as assinaturas sobre o PDF (experimento B), só quando o modo é "pdf".
     */
    private function pdfComAssinaturas(string $pdf, Contrato $contrato): string
    {
        if (config('assinaturas.modo') !== 'pdf') {
            return $pdf;
        }

        $imagens = TagsDocumento::imagensDoContrato($contrato);
        $carimbos = [];

        foreach (config('assinaturas.carimbos', []) as $etiqueta => $posicao) {
            if (isset($imagens[$etiqueta])) {
                $carimbos[$etiqueta] = [...$posicao, 'caminho' => $imagens[$etiqueta]];
            }
        }

        return $this->carimbo->aplicar($pdf, $carimbos);
    }
}
