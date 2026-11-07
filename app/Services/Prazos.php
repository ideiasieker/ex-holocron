<?php

namespace App\Services;

use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoPublicacao;
use App\Enums\TipoContagem;
use App\Models\Andamento;
use App\Models\EstadoPrazo;
use App\Models\Prazo;
use App\Models\Publicacao;
use App\Models\User;
use App\Support\Avisos;
use App\Support\DiasUteis;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Regras do prazo processual (D08, D42; especificação 7.4; núcleo D-09, D-105a):
 *
 * - Nasce de publicação, de andamento do processo ou manual.
 * - Nasce com a versão 1 gravada no histórico.
 * - Recalcular gera nova versão, com motivo obrigatório; a anterior fica no histórico.
 * - Prazo vindo de publicação exige que ela esteja vinculada a processo, e
 *   marca a publicação como tratada. Uma publicação gera no máximo um prazo.
 *
 * Pedidos de remarcação ficam em App\Services\Remarcacoes.
 */
class Prazos
{
    public const AVISO_VENCIMENTO = 'prazo_vencendo';

    /**
     * Antecedência do aviso de prazo, em dias úteis (D55).
     */
    public const DIAS_UTEIS_DE_AVISO = 2;

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados, User $autor, Publicacao|Andamento|null $origem = null): Prazo
    {
        if ($origem instanceof Publicacao && $origem->processo_id === null) {
            throw new LogicException('Vincule a publicação a um processo antes de criar o prazo (núcleo D-105a).');
        }

        $publicacao = $origem instanceof Publicacao ? $origem : null;
        $andamento = $origem instanceof Andamento ? $origem : null;

        return DB::transaction(function () use ($dados, $autor, $origem, $publicacao, $andamento): Prazo {
            $prazo = Prazo::create([
                ...$dados,
                'publicacao_id' => $publicacao?->id,
                'andamento_id' => $andamento?->id,
                'processo_id' => $origem?->processo_id ?? $dados['processo_id'] ?? null,
                'versao' => 1,
            ]);

            $this->gravarVersao($prazo, $autor, 'Cadastro do prazo.');

            if ($publicacao !== null) {
                $publicacao->update([
                    'situacao' => SituacaoPublicacao::Tratada,
                    'tratada_por' => $autor->id,
                    'tratada_em' => now(),
                ]);
            }

            return $prazo;
        });
    }

    /**
     * @param  array<string, mixed>  $novos  data_inicio, dias, tipo_contagem, data_fim e/ou responsavel_id
     */
    public function recalcular(Prazo $prazo, array $novos, string $motivo, User $autor): Prazo
    {
        if (trim($motivo) === '') {
            throw new LogicException('Informe o motivo do recálculo do prazo.');
        }

        return DB::transaction(function () use ($prazo, $novos, $motivo, $autor): Prazo {
            $prazo->fill(array_intersect_key($novos, array_flip(Prazo::CAMPOS_VERSIONADOS)));

            // Lista de responsáveis (etapa 23): o primeiro vira o responsavel_id; a lista inteira vai para o prazo e para a versão.
            $responsaveis = isset($novos['responsaveis']) ? array_values(array_unique(array_map('intval', $novos['responsaveis']))) : null;

            if ($responsaveis !== null && $responsaveis !== []) {
                $prazo->responsavel_id = $responsaveis[0];
            }

            $prazo->versao = $prazo->versao + 1;
            $prazo->save();

            if ($responsaveis !== null && $responsaveis !== []) {
                $prazo->responsaveis()->sync($responsaveis);
            }

            $this->gravarVersao($prazo, $autor, $motivo);

            return $prazo;
        });
    }

    /**
     * Data final em dias úteis (com os feriados do tribunal) ou corridos. O
     * cálculo final é do advogado responsável (núcleo D-10).
     */
    public static function calcularFim(CarbonInterface $inicio, int $dias, TipoContagem $contagem, ?string $tribunal = null): Carbon
    {
        return $contagem === TipoContagem::DiasUteis
            ? DiasUteis::somar($inicio, $dias, $tribunal)
            : Carbon::parse($inicio)->addDays($dias);
    }

    /**
     * Estado do prazo: aberto, cumprido, perdido, suspenso, cancelado ou outro
     * cadastrado (núcleo D-84; D43). A mudança fica na auditoria.
     */
    public function mudarEstado(Prazo $prazo, EstadoPrazo $estado, User $autor): Prazo
    {
        if (! $estado->ativo) {
            throw new LogicException('Este estado está desativado.');
        }

        $prazo->update(['estado_id' => $estado->id]);

        return $prazo;
    }

    /**
     * Aviso ao responsável dois dias úteis antes do fim do prazo, uma vez por
     * versão (D55, ajusta o "um dia antes" da núcleo D-27; D-87a: sem outro lembrete).
     */
    public function avisarVencimentos(): int
    {
        $amanha = today()->addDay();
        $limite = DiasUteis::somar(today(), self::DIAS_UTEIS_DE_AVISO);
        $avisados = 0;

        Prazo::query()
            ->with(['responsavel', 'responsaveis', 'processo'])
            ->where('estado_id', EstadoPrazo::doSistema(SituacaoPrazo::Aberto)->id)
            ->whereDate('data_fim', '>=', $amanha)
            ->whereDate('data_fim', '<=', $limite)
            ->each(function (Prazo $prazo) use (&$avisados): void {
                // Todos os responsáveis do prazo recebem o aviso, uma vez por versão.
                $destinatarios = $prazo->responsaveis->push($prazo->responsavel)->filter()->unique('id');

                foreach ($destinatarios as $usuario) {
                    $jaAvisado = $usuario->notifications()
                        ->where('data->tipo', self::AVISO_VENCIMENTO)
                        ->where('data->prazo_id', $prazo->id)
                        ->where('data->versao', $prazo->versao)
                        ->exists();

                    if ($jaAvisado || ! $usuario->ativo) {
                        continue;
                    }

                    Avisos::paraUsuario(
                        $usuario,
                        self::AVISO_VENCIMENTO,
                        'Prazo vence em '.$prazo->data_fim->format('d/m/Y'),
                        "\"{$prazo->descricao}\" no processo ".($prazo->processo?->numeroCnjFormatado() ?? 'extrajudicial').' vence em '.$prazo->data_fim->format('d/m/Y').'.',
                        ['prazo_id' => $prazo->id, 'versao' => $prazo->versao, 'processo_id' => $prazo->processo_id],
                    );
                    $avisados++;
                }
            });

        return $avisados;
    }

    private function gravarVersao(Prazo $prazo, User $autor, string $motivo): void
    {
        $prazo->historico()->create([
            'versao' => $prazo->versao,
            'data_inicio' => $prazo->data_inicio,
            'dias' => $prazo->dias,
            'tipo_contagem' => $prazo->tipo_contagem,
            'data_fim' => $prazo->data_fim,
            'responsavel_id' => $prazo->responsavel_id,
            'responsaveis_ids' => $prazo->responsaveis()->pluck('users.id')->map(fn ($id): int => (int) $id)->all(),
            'motivo' => $motivo,
            'autor_id' => $autor->id,
            'criado_em' => now(),
        ]);
    }
}
