<?php

namespace App\Console\Commands;

use App\Support\NumeroCnj;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Gera uma cópia fictícia do backup do Astrea, com a mesma estrutura e os
 * mesmos códigos, para testar a importação no ambiente dev sem dados reais
 * (CLAUDE.md: dados de produção nunca vão para o dev). Roda no computador
 * de quem tem o backup; o resultado é que vai para o dev.
 */
#[Signature('astrea:anonimizar {origem : Pasta com os CSVs reais} {destino : Pasta para a cópia fictícia}')]
#[Description('Cria uma cópia fictícia do backup do Astrea para testar a importação no dev')]
class AnonimizarAstrea extends Command
{
    /** Arquivos que a importação usa; os demais (financeiro, documentos) não vão. */
    private const ARQUIVOS = [
        'Usuário.csv', 'Ações.csv', 'Varas.csv', 'Qualificações.csv', 'Etiquetas.csv', 'Listas de tarefa.csv',
        'Contatos.csv', 'Processos.csv', 'Tarefas.csv', 'Eventos.csv', 'Audiências.csv', 'Publicações.csv', 'Históricos.csv',
    ];

    private const QUALIFICACOES_CONHECIDAS = [
        'autor', 'autora', 'reu', 're', 'requerente', 'requerido', 'reclamante', 'reclamado', 'apelante', 'apelado', 'agravante', 'agravado',
        'recorrente', 'recorrido', 'embargante', 'embargado', 'impetrante', 'impetrado', 'executado', 'executante', 'querelante', 'querelado',
        'testemunha', 'perito', 'parte', 'cliente', 'interessado', 'representante', 'representado', 'acusado', 'envolvido', 'litisconsorte',
    ];

    /** Colunas que a troca lê. */
    private const COLUNAS = [
        'Código', 'Login', 'Apelido', 'Nome', 'Tipo do contato', 'Ruas', 'Números', 'Complementos', 'Bairros', 'CEP', 'Número dos telefones',
        'Endereços de email', 'CPF', 'RG', 'CNH', 'CTPS', 'Título de eleitor', 'PIS', 'Certidão reservista', 'Nome da mãe', 'Nome do pai',
        'Comentário', 'Sites', 'Empresa ou Contato na Empresa', 'Ano de nascimento', 'Número do processo', 'Titulo', 'Descrição', 'Observação',
        'Decisão da Ficha do Processo', 'Url do Processo', 'Comentários', 'Detalhes', 'Fórum', 'Endereço', 'Sala do Fórum', 'Matéria', 'Tipo',
    ];

    private Generator $faker;

    /** @var array<string, string> */
    private array $cnjs = [];

    /** @var array<string, string> */
    private array $documentos = [];

    public function handle(): int
    {
        if (app()->isProduction() || ! class_exists(Factory::class)) {
            $this->error('Rode no computador local, não em produção.');

            return self::FAILURE;
        }

        $origem = rtrim($this->argument('origem'), '/\\');
        $destino = rtrim($this->argument('destino'), '/\\');

        if (realpath($origem) === realpath($destino)) {
            $this->error('O destino precisa ser outra pasta.');

            return self::FAILURE;
        }

        if (! is_dir($destino)) {
            mkdir($destino, 0777, true);
        }

        $this->faker = Factory::create('pt_BR');
        $this->faker->seed(31102026);

        foreach (self::ARQUIVOS as $arquivo) {
            $entrada = $origem.DIRECTORY_SEPARATOR.$arquivo;

            if (! is_file($entrada)) {
                continue;
            }

            if (filesize($entrada) <= 1) {
                copy($entrada, $destino.DIRECTORY_SEPARATOR.$arquivo);

                continue;
            }

            $linhas = $this->copiar($entrada, $destino.DIRECTORY_SEPARATOR.$arquivo, fn (array $linha): array => $this->trocar($arquivo, $linha));
            $this->line("{$arquivo}: {$linhas}");
        }

        $this->info("Cópia fictícia em {$destino}.");

        return self::SUCCESS;
    }

    /**
     * @param  callable(array<string, string>): array<string, string>  $trocar
     */
    private function copiar(string $entrada, string $saida, callable $trocar): int
    {
        $ler = fopen($entrada, 'r');
        $gravar = fopen($saida, 'w');
        $cabecalho = fgetcsv($ler, 0, ',', '"', '');
        $cabecalho[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecalho[0]);
        fwrite($gravar, "\xEF\xBB\xBF");
        fputcsv($gravar, $cabecalho, ',', '"', '');
        $total = 0;

        while (($valores = fgetcsv($ler, 0, ',', '"', '')) !== false) {
            if ($valores === [null]) {
                continue;
            }

            $linha = array_combine($cabecalho, array_slice(array_pad(array_map(fn (?string $valor): string => (string) $valor, $valores), count($cabecalho), ''), 0, count($cabecalho)));
            // O backup diferencial traz só algumas colunas: as que faltam entram vazias e não saem.
            $trocada = $trocar($linha + array_fill_keys(self::COLUNAS, ''));
            fputcsv($gravar, array_map(fn (string $coluna): string => (string) $trocada[$coluna], $cabecalho), ',', '"', '');
            $total++;
        }

        fclose($ler);
        fclose($gravar);

        return $total;
    }

    /**
     * @param  array<string, string>  $l
     * @return array<string, string>
     */
    private function trocar(string $arquivo, array $l): array
    {
        $f = $this->faker;

        switch ($arquivo) {
            case 'Usuário.csv':
                $l['Login'] = 'usuario'.substr($l['Código'], -4).'@exemplo.test';
                $l['Apelido'] = $f->firstName();
                break;

            case 'Qualificações.csv':
                $nome = mb_strtolower(trim(preg_replace('/\p{Mn}/u', '', (string) normalizer_normalize($l['Nome'], \Normalizer::FORM_D))));
                $l['Nome'] = in_array($nome, self::QUALIFICACOES_CONHECIDAS, true) ? $l['Nome'] : 'Parte';
                break;

            case 'Contatos.csv':
                $pj = $l['Tipo do contato'] === 'Pessoa Jurídica';
                $l['Nome'] = $pj ? $f->company() : $f->name();
                $l['Apelido'] = $l['Apelido'] !== '' ? $f->firstName() : '';
                foreach (['Ruas' => fn () => $f->streetName(), 'Números' => fn () => (string) $f->buildingNumber(), 'Complementos' => fn () => $f->optional(0.3, '')->secondaryAddress(), 'Bairros' => fn () => $f->citySuffix().' '.$f->lastName(), 'CEP' => fn () => $f->postcode(), 'Número dos telefones' => fn () => '55'.$f->areaCode().'9'.$f->numerify('########'), 'Endereços de email' => fn () => $f->unique()->safeEmail()] as $coluna => $gerar) {
                    $l[$coluna] = $this->cadaItem($l[$coluna], $gerar);
                }
                $l['CPF'] = $this->documento($l['CPF']);
                foreach (['RG', 'CNH', 'CTPS', 'Título de eleitor', 'PIS', 'Certidão reservista'] as $coluna) {
                    $l[$coluna] = $l[$coluna] !== '' ? $f->numerify(str_repeat('#', min(11, max(5, strlen(preg_replace('/\D/', '', $l[$coluna])))))) : '';
                }
                foreach (['Nome da mãe' => fn () => $f->name('female'), 'Nome do pai' => fn () => $f->name('male'), 'Comentário' => fn () => $this->frase(8), 'Sites' => fn () => 'www.exemplo'.$f->numberBetween(1, 999).'.test', 'Empresa ou Contato na Empresa' => fn () => $f->company()] as $coluna => $gerar) {
                    $l[$coluna] = $l[$coluna] !== '' ? $gerar() : '';
                }
                if ($l['Ano de nascimento'] !== '') {
                    $l['Ano de nascimento'] = (string) $f->numberBetween(1940, 2005);
                }
                break;

            case 'Processos.csv':
                $l['Número do processo'] = $this->cnj($l['Número do processo']);
                foreach (['Titulo', 'Descrição', 'Observação', 'Decisão da Ficha do Processo'] as $coluna) {
                    $l[$coluna] = $l[$coluna] !== '' ? $this->frase(6) : '';
                }
                $l['Url do Processo'] = '';
                break;

            case 'Tarefas.csv':
                // Mesmo formato do Astrea: título, linha em branco e detalhe.
                $l['Descrição'] = $f->randomElement(self::TAREFAS)
                    .(str_contains($l['Descrição'], "\n") ? "\n\n".$f->randomElement(self::DETALHES).' '.rtrim($f->name(), '.').'.' : '');
                // Comentários em português; as menções "@[Nome](código)" ficam, com outro nome.
                $l['Comentários'] = $this->cadaItem($l['Comentários'], function (string $original) use ($f): string {
                    preg_match_all('/@\[[^\]]+\]\(([^)\s]+)\)/', $original, $mencoes);
                    $prefixo = implode(' ', array_map(fn (string $codigo): string => '@['.$f->firstName().' '.$f->lastName().']('.$codigo.')', $mencoes[1]));

                    return trim($prefixo.' '.$f->randomElement(self::COMENTARIOS));
                });
                break;

            case 'Eventos.csv':
                $l['Descrição'] = $this->frase(5);
                $l['Detalhes'] = $l['Detalhes'] !== '' ? $this->frase(10) : '';
                break;

            case 'Audiências.csv':
                $l['Nome'] = $f->randomElement(['Audiência de conciliação', 'Audiência de instrução', 'Audiência una', 'Sessão de julgamento']);
                $l['Fórum'] = $l['Fórum'] !== '' ? 'Fórum '.$f->city() : '';
                $l['Endereço'] = $l['Endereço'] !== '' ? $f->streetAddress() : '';
                $l['Sala do Fórum'] = $l['Sala do Fórum'] !== '' ? 'Sala '.$f->numberBetween(1, 30) : '';
                $l['Comentários'] = $l['Comentários'] !== '' ? $this->frase(8) : '';
                break;

            case 'Publicações.csv':
                preg_match('/\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}/', $l['Matéria'], $numero);
                $l['Matéria'] = $this->paragrafo(4).(isset($numero[0]) ? ' Processo '.NumeroCnj::formatar($this->cnj($numero[0])).'.' : '');
                break;

            case 'Históricos.csv':
                $l['Descrição'] = $l['Tipo'] === 'Andamento' ? $f->randomElement(['Conclusos para despacho', 'Juntada de petição', 'Publicado despacho', 'Expedição de intimação', 'Decorrido prazo', 'Remetidos os autos']).' '.$f->numerify('###') : $this->frase(6);
                break;
        }

        return $l;
    }

    /**
     * Troca cada item de uma lista "a; b; c", mantendo a quantidade.
     */
    /** Títulos fictícios de tarefas, em português. */
    private const TAREFAS = [
        'Protocolar contestação', 'Ligar para o cliente', 'Juntar procuração', 'Elaborar recurso de apelação', 'Conferir publicação',
        'Preparar memoriais', 'Enviar contrato de honorários', 'Agendar reunião com o cliente', 'Calcular custas', 'Pedir certidão',
        'Revisar petição inicial', 'Acompanhar audiência', 'Responder e-mail do cliente', 'Juntar comprovante de pagamento', 'Impugnar laudo pericial',
    ];

    /** Comentários fictícios de tarefas. */
    private const COMENTARIOS = [
        'Cliente enviou os documentos por e-mail.', 'Petição protocolada, aguardando despacho.', 'Liguei e deixei recado.', 'Prazo conferido no sistema do tribunal.',
        'Pode revisar antes de protocolar?', 'Feito, segue o comprovante na pasta.', 'Aguardando retorno do cliente.', 'Audiência confirmada com o cliente.',
        'Ajustei o texto conforme combinado.', 'Falta a procuração assinada.',
    ];

    /** Detalhes fictícios de tarefas. */
    private const PALAVRAS = [
        'cliente', 'processo', 'petição', 'audiência', 'prazo', 'documento', 'contrato', 'parte', 'juntada',
        'despacho', 'intimação', 'recurso', 'pagamento', 'proposta', 'reunião', 'retorno', 'análise', 'minuta',
        'relatório', 'acordo', 'certidão', 'procuração', 'sentença', 'cobrança', 'honorários', 'providência',
        'conferir', 'revisar', 'enviar', 'protocolar', 'aguardar', 'confirmar', 'atualizar', 'verificar', 'de', 'a',
        'o', 'para', 'com', 'em', 'do', 'da', 'no', 'na', 'pendente', 'concluído', 'urgente', 'retornar', 'ligar',
    ];

    private const DETALHES = [
        'Conferir os documentos enviados por', 'Combinar os próximos passos com', 'Pedir a cópia assinada para', 'Avisar sobre o prazo a', 'Retornar a ligação de',
    ];

    private function cadaItem(string $valor, callable $gerar): string
    {
        if (trim($valor) === '') {
            return $valor;
        }

        return implode('; ', array_map(fn (string $item): string => trim($item) === '' ? '' : (string) $gerar($item), explode('; ', $valor)));
    }

    /**
     * Número CNJ fictício e válido, com a mesma justiça e tribunal. O mesmo
     * número real vira sempre o mesmo fictício (os repetidos continuam repetidos).
     */
    private function cnj(string $valor): string
    {
        $digitos = preg_replace('/\D/', '', $valor);

        if ($digitos === '') {
            return '';
        }

        if (strlen($digitos) !== 20) {
            return $this->faker->numerify(str_repeat('#', strlen($digitos)));
        }

        return $this->cnjs[$digitos] ??= (function () use ($digitos): string {
            $sequencial = $this->faker->numerify('#######');
            $base = $sequencial.'00'.substr($digitos, 9, 11);

            return $sequencial.NumeroCnj::digitoVerificador($base).substr($digitos, 9, 11);
        })();
    }

    private function documento(string $valor): string
    {
        $digitos = preg_replace('/\D/', '', $valor);

        if ($digitos === '') {
            return '';
        }

        return $this->documentos[$digitos] ??= strlen($digitos) === 14 ? $this->faker->unique()->cnpj() : $this->faker->unique()->cpf();
    }

    /**
     * Frase fictícia em português. O Faker pt_BR gera latim (lorem ipsum), que não pode aparecer no Holocron.
     */
    private function frase(int $palavras): string
    {
        $texto = collect(range(1, $palavras))
            ->map(fn (int $indice): string => $this->faker->randomElement(self::PALAVRAS))
            ->implode(' ');

        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1).'.';
    }

    /**
     * Parágrafo fictício em português, com frases de 5 a 10 palavras.
     */
    private function paragrafo(int $frases): string
    {
        return collect(range(1, $frases))
            ->map(fn (int $indice): string => $this->frase($this->faker->numberBetween(5, 10)))
            ->implode(' ');
    }
}
