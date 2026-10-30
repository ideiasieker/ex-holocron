<?php

namespace App\Services;

use App\Enums\SituacaoPublicacao;
use App\Models\Andamento;
use App\Models\Prazo;
use App\Models\Publicacao;
use App\Models\User;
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
            $prazo->versao = $prazo->versao + 1;
            $prazo->save();

            $this->gravarVersao($prazo, $autor, $motivo);

            return $prazo;
        });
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
            'motivo' => $motivo,
            'autor_id' => $autor->id,
            'criado_em' => now(),
        ]);
    }
}
