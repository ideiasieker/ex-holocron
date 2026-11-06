<?php

namespace App\Services;

use App\DTOs\SugestaPrazoDTO;
use App\Enums\TipoContagem;
use App\Models\Prazo;
use App\Models\Publicacao;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class SugestorPrazo
{
    private const FERIADOS_FEDERAIS = [
        '01-01', // Ano Novo
        '21-04', // Tiradentes
        '01-05', // Dia do Trabalho
        '07-09', // Independência
        '12-10', // Nossa Senhora Aparecida
        '02-11', // Finados
        '15-11', // Proclamação da República
        '20-11', // Consciência Negra
        '25-12', // Natal
    ];

    private const TRIBUNAL_URLS = [
        'TJ-SP' => 'https://www.tjsp.jus.br',
        'TJ-RJ' => 'https://www.tjrj.jus.br',
        'TJ-MG' => 'https://www.tjmg.jus.br',
        'STJ' => 'https://www.stj.jus.br',
        'STF' => 'https://www.stf.jus.br',
    ];

    public function analisarRapido(Publicacao $publicacao): SugestaPrazoDTO
    {
        $resultado = $this->extrairPrazoComConfianca($publicacao);

        if ($resultado['dias'] === null) {
            throw new \Exception('Não foi possível extrair o número de dias da publicação');
        }

        $tipoContagem = TipoContagem::DiasUteis->value;
        $dataInicio = $publicacao->data_publicacao ?? now()->toDateObject();
        $dataFim = $this->calcularDataFim(Carbon::instance($dataInicio), $resultado['dias'], $tipoContagem, $publicacao->tribunal);

        return new SugestaPrazoDTO(
            data_inicio: Carbon::instance($dataInicio),
            dias: $resultado['dias'],
            tipo_contagem: $tipoContagem,
            data_fim: $dataFim,
            motivo_calculo: $this->gerarMotivo($resultado['dias'], $dataInicio, $publicacao->tribunal),
            confianca: $resultado['confianca'],
            detalhes_feriados: [],
        );
    }

    public function analisarCompleto(Publicacao $publicacao): SugestaPrazoDTO
    {
        $dto = $this->analisarRapido($publicacao);

        // Carregar feriados para exibir detalhes
        $feriados = $this->buscarFeriados($publicacao->tribunal, $dto->data_inicio->year);
        $feriadosNoIntervalo = $this->feriadosNoIntervalo($dto->data_inicio, $dto->data_fim, $feriados);

        return new SugestaPrazoDTO(
            data_inicio: $dto->data_inicio,
            dias: $dto->dias,
            tipo_contagem: $dto->tipo_contagem,
            data_fim: $dto->data_fim,
            motivo_calculo: $dto->motivo_calculo,
            confianca: $dto->confianca,
            detalhes_feriados: $feriadosNoIntervalo,
        );
    }

    public function temPrazoExistente(Publicacao $publicacao): ?Prazo
    {
        return $publicacao->prazos()->first();
    }

    private function extrairPrazoComConfianca(Publicacao $publicacao): array
    {
        // Tentativa 1: JSON dados_estruturados
        if ($publicacao->dados_estruturados) {
            $prazo = $this->extrairDoJSON($publicacao);
            if ($prazo !== null) {
                return ['dias' => $prazo, 'confianca' => 1.0];
            }
        }

        // Tentativa 2: Regex no conteúdo
        if ($publicacao->conteudo) {
            $prazo = $this->extrairPorRegex($publicacao->conteudo);
            if ($prazo !== null) {
                return ['dias' => $prazo, 'confianca' => 0.8];
            }
        }

        return ['dias' => null, 'confianca' => 0.5];
    }

    private function extrairDoJSON(Publicacao $publicacao): ?int
    {
        $data = $publicacao->dados_estruturados;

        if (isset($data['prazo'])) {
            return (int) $data['prazo'];
        }

        if (isset($data['prazo_dias'])) {
            return (int) $data['prazo_dias'];
        }

        if (isset($data['dias'])) {
            return (int) $data['dias'];
        }

        return null;
    }

    private function extrairPorRegex(string $conteudo): ?int
    {
        $padroes = [
            '/(\d+)\s+dias?\s+(?:úteis|uteis)/',
            '/(\d+)\s+dias?\s+(?:corridos|calendario)/',
            '/(?:prazo|termo)\s+de\s+(\d+)\s+dias/',
            '/a\s+parte\s+tem\s+(\d+)\s+dias/',
        ];

        foreach ($padroes as $padrao) {
            if (preg_match($padrao, $conteudo, $matches)) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    private function calcularDataFim(Carbon $dataInicio, int $dias, string $tipoContagem, string $tribunal): Carbon
    {
        $feriados = $this->buscarFeriados($tribunal, $dataInicio->year);

        if ($tipoContagem === TipoContagem::DiasUteis->value) {
            return $this->calcularDiasUteis($dataInicio, $dias, $feriados)
                ->subDays($this->contarDiasUteis(Carbon::now(), Carbon::now()->addDays(2), $feriados));
        }

        return $dataInicio->addDays($dias)
            ->subDays($this->contarDiasUteis(Carbon::now(), Carbon::now()->addDays(2), $feriados));
    }

    private function calcularDiasUteis(Carbon $dataInicio, int $numeroDias, array $feriados): Carbon
    {
        $dataAtual = $dataInicio->copy()->addDay();
        $diasContados = 0;

        while ($diasContados < $numeroDias) {
            if (! $dataAtual->isWeekend() && ! $this->ehFeriado($dataAtual, $feriados)) {
                $diasContados++;
            }
            if ($diasContados < $numeroDias) {
                $dataAtual->addDay();
            }
        }

        return $dataAtual;
    }

    private function contarDiasUteis(Carbon $dataInicio, Carbon $dataFim, array $feriados): int
    {
        $count = 0;
        $data = $dataInicio->copy();

        while ($data <= $dataFim) {
            if (! $data->isWeekend() && ! $this->ehFeriado($data, $feriados)) {
                $count++;
            }
            $data->addDay();
        }

        return $count;
    }

    private function buscarFeriados(string $tribunal, int $ano): array
    {
        $cacheKey = "feriados:{$tribunal}:{$ano}";

        return Cache::remember($cacheKey, now()->addDays(7), function () {
            $feriados = $this->feriadosFederais();

            // TODO: integração com ConsultorFeriados para buscar feriados estaduais/municipais
            // por enquanto usa apenas feriados federais

            return $feriados;
        });
    }

    private function feriadosFederais(): array
    {
        return array_map(fn ($data) => Carbon::createFromFormat('m-d', $data), self::FERIADOS_FEDERAIS);
    }

    private function ehFeriado(Carbon $data, array $feriados): bool
    {
        foreach ($feriados as $feriado) {
            if ($data->month === $feriado->month && $data->day === $feriado->day) {
                return true;
            }
        }

        return false;
    }

    private function feriadosNoIntervalo(Carbon $dataInicio, Carbon $dataFim, array $feriados): array
    {
        $resultado = [];
        $data = $dataInicio->copy();

        while ($data <= $dataFim) {
            if ($this->ehFeriado($data, $feriados)) {
                $resultado[] = $data->format('Y-m-d');
            }
            $data->addDay();
        }

        return $resultado;
    }

    private function gerarMotivo(int $dias, object $dataInicio, string $tribunal): string
    {
        $dataInicioFormatada = Carbon::instance($dataInicio)->format('d/m/Y');

        return "$dias dias úteis desde $dataInicioFormatada, menos 2 dias de segurança";
    }
}
