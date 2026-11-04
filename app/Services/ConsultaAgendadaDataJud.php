<?php

namespace App\Services;

use App\Enums\FontePublicacao;
use App\Exceptions\DataJudBloqueado;
use App\Models\ProcessoMonitorado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

/**
 * Consulta automática do DataJud dos processos monitorados (substitui o botão manual).
 *
 * Regras:
 * - Só consulta entre 18h e 6h (horário de Brasília). Fora disso, não faz nenhuma requisição.
 * - Cada processo é consultado em um horário sorteado dentro da janela, e a próxima consulta cai 2 ou 3 dias depois.
 *   Como o intervalo nunca passa de 3 dias e meio, sempre há ao menos duas consultas em cada semana.
 * - Cada rodada consulta no máximo LIMITE_POR_RODADA processos, com uma pausa de PAUSA_ENTRE_CONSULTAS_US entre eles
 *   (cerca de 10 por minuto, bem abaixo do que a API aceita). A agenda roda a cada 15 minutos, então não há
 *   requisições simultâneas: a rodada anterior termina antes da próxima começar (withoutOverlapping).
 * - Se o DataJud responder com limite excedido (429) ou recusar a chave, a rodada para na hora e nada mais é tentado.
 * - Falha de um processo (ex.: processo não encontrado) reagenda só esse processo, para o dia seguinte, dentro da janela.
 */
class ConsultaAgendadaDataJud
{
    public const FUSO = 'America/Sao_Paulo';

    /** Início da janela (18h) e fim (6h, exclusive). */
    public const HORA_INICIO = 18;

    public const HORA_FIM = 6;

    /** Processos por rodada da agenda. */
    public const LIMITE_POR_RODADA = 10;

    /** Pausa entre duas consultas da mesma rodada, em microssegundos (6 s). */
    public const PAUSA_ENTRE_CONSULTAS_US = 6_000_000;

    /** Minutos de uma janela inteira (18h até 6h). */
    private const MINUTOS_DA_JANELA = 12 * 60;

    public function __construct(private AndamentosDataJud $andamentos) {}

    public function dentroDaJanela(Carbon $momento): bool
    {
        $hora = $momento->copy()->setTimezone(self::FUSO)->hour;

        return $hora >= self::HORA_INICIO || $hora < self::HORA_FIM;
    }

    /**
     * Horário sorteado na janela que começa às 18h do dia informado (vai até as 6h do dia seguinte).
     */
    public function sortearHorario(Carbon $dia): Carbon
    {
        return $dia->copy()->setTimezone(self::FUSO)->startOfDay()
            ->addHours(self::HORA_INICIO)
            ->addMinutes(random_int(0, self::MINUTOS_DA_JANELA - 1));
    }

    /**
     * Próxima consulta depois de uma bem-sucedida: entre 2 e 3 dias.
     */
    public function proximaAposConsulta(Carbon $agora): Carbon
    {
        return $this->sortearHorario($agora->copy()->addDays(random_int(2, 3)));
    }

    /**
     * Nova tentativa depois de uma falha de um processo: no dia seguinte.
     */
    public function proximaAposFalha(Carbon $agora): Carbon
    {
        return $this->sortearHorario($agora->copy()->addDay());
    }

    /**
     * Roda uma rodada da agenda.
     *
     * @return array{consultados: int, falhas: int, bloqueado: bool}
     */
    public function executar(Carbon $agora): array
    {
        $resultado = ['consultados' => 0, 'falhas' => 0, 'bloqueado' => false];

        if (! $this->dentroDaJanela($agora)) {
            return $resultado;
        }

        // O banco guarda e compara datas no fuso da aplicação (UTC): o instante de agora é convertido antes de usar.
        $agora = $agora->copy()->setTimezone(config('app.timezone'));

        // Processo monitorado sem horário (novo ou recém-ativado): entra em um horário sorteado nos próximos 4 dias, para espalhar a carga.
        ProcessoMonitorado::query()
            ->where('ativo', true)
            ->where('fonte', FontePublicacao::Datajud)
            ->whereNull('proxima_consulta_em')
            ->whereHas('processo')
            ->pluck('id')
            ->each(fn (int $id) => $this->gravar($id, ['proxima_consulta_em' => $this->sortearHorario($agora->copy()->addDays(random_int(0, 3)))]));

        $devidos = ProcessoMonitorado::query()
            ->where('ativo', true)
            ->where('fonte', FontePublicacao::Datajud)
            ->where('proxima_consulta_em', '<=', $agora)
            ->whereHas('processo')
            ->with('processo')
            ->orderBy('proxima_consulta_em')
            ->limit(self::LIMITE_POR_RODADA)
            ->get();

        foreach ($devidos as $posicao => $monitorado) {
            if ($posicao > 0) {
                $this->pausar();
            }

            try {
                $this->andamentos->sincronizar($monitorado->processo);

                $this->gravar($monitorado->id, [
                    'ultima_consulta_em' => $agora,
                    'proxima_consulta_em' => $this->proximaAposConsulta($agora),
                    'falhas_seguidas' => 0,
                    'ultimo_erro' => null,
                ]);
                $resultado['consultados']++;
            } catch (DataJudBloqueado $erro) {
                Log::warning('Rodada do DataJud parada: o serviço bloqueou ou recusou as consultas', ['motivo' => $erro->getMessage()]);
                $resultado['bloqueado'] = true;

                break;
            } catch (LogicException|RuntimeException $erro) {
                $this->gravar($monitorado->id, [
                    'ultima_consulta_em' => $agora,
                    'proxima_consulta_em' => $this->proximaAposFalha($agora),
                    'falhas_seguidas' => $monitorado->falhas_seguidas + 1,
                    'ultimo_erro' => Str::limit($erro->getMessage(), 250),
                ]);
                Log::warning('Consulta do DataJud falhou para um processo monitorado', ['processo_id' => $monitorado->processo_id, 'motivo' => $erro->getMessage()]);
                $resultado['falhas']++;
            }
        }

        return $resultado;
    }

    protected function pausar(): void
    {
        usleep(self::PAUSA_ENTRE_CONSULTAS_US);
    }

    /**
     * Grava direto no banco: a consulta automática não entra na auditoria a cada rodada.
     *
     * @param  array<string, mixed>  $dados
     */
    private function gravar(int $monitoradoId, array $dados): void
    {
        $dados = array_map(
            fn (mixed $valor): mixed => $valor instanceof Carbon ? $valor->copy()->setTimezone(config('app.timezone')) : $valor,
            $dados,
        );

        ProcessoMonitorado::query()->whereKey($monitoradoId)->update($dados);
    }
}
