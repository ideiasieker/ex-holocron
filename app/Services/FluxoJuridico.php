<?php

namespace App\Services;

use App\Enums\SituacaoCaso;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Os três caminhos do trabalho jurídico, sempre a partir do contato (D39):
 *
 * 1. Contato → Atendimento → Caso, que continua como caso ou vira processo.
 * 2. Contato → Caso direto, que pode virar processo.
 * 3. Contato → Processo direto.
 *
 * Na conversão de caso em processo (núcleo D-15, D-24, D-70, D-72, D-74;
 * D17): contatos e responsáveis são copiados, a descrição vira o objeto, a
 * regra de rateio e o nível de acesso passam ao processo, e o caso fica
 * marcado como convertido, com o histórico preservado.
 */
class FluxoJuridico
{
    /**
     * Caminho 1: caso aberto a partir do atendimento. O contato principal do
     * atendimento entra como cliente.
     */
    public function abrirCasoDoAtendimento(Atendimento $atendimento, ?string $descricao = null): Caso
    {
        $cliente = $atendimento->contatoPrincipal() ?? $atendimento->contatos()->first();

        if ($cliente === null) {
            throw new LogicException('O atendimento não tem contato. Todo caso nasce de um contato (núcleo D-08, D-68).');
        }

        return DB::transaction(function () use ($atendimento, $cliente, $descricao): Caso {
            $caso = Caso::create([
                'atendimento_id' => $atendimento->id,
                'descricao' => $descricao ?? $atendimento->descricao,
                'area_id' => $atendimento->area_id,
                'situacao' => SituacaoCaso::Aberto,
            ]);

            $caso->vincularContato($cliente, $this->qualificacaoCliente(), principal: true);
            $caso->responsaveis()->sync($atendimento->responsaveis()->pluck('users.id'));

            return $caso;
        });
    }

    /**
     * Caminho 2: caso aberto direto, sem atendimento (D-69).
     *
     * @param  array<string, mixed>  $dados
     */
    public function abrirCaso(Contato $cliente, string $descricao, array $dados = []): Caso
    {
        return DB::transaction(function () use ($cliente, $descricao, $dados): Caso {
            $caso = Caso::create([
                ...$dados,
                'descricao' => $descricao,
                'situacao' => SituacaoCaso::Aberto,
            ]);

            $caso->vincularContato($cliente, $this->qualificacaoCliente(), principal: true);

            return $caso;
        });
    }

    /**
     * Caso vira processo. Um caso gera no máximo um processo (núcleo D-06).
     *
     * @param  array<string, mixed>  $dadosProcesso
     */
    public function converterEmProcesso(Caso $caso, array $dadosProcesso): Processo
    {
        // Lê do banco: valores padrão (nível de acesso) e conversões feitas em outra requisição.
        $caso->refresh();

        if ($caso->foiConvertido()) {
            throw new LogicException('Este caso já virou processo. Um caso gera no máximo um processo (núcleo D-06).');
        }

        return DB::transaction(function () use ($caso, $dadosProcesso): Processo {
            $processo = Processo::create([
                'objeto' => $caso->descricao,
                'area_id' => $caso->area_id,
                'regra_rateio_id' => $caso->regra_rateio_id,
                'nivel_acesso' => $caso->nivel_acesso,
                'equipe_id' => $caso->equipe_id,
                ...$dadosProcesso,
            ]);

            foreach ($caso->contatos()->get() as $contato) {
                $processo->contatos()->attach($contato->id, [
                    'qualificacao_id' => $contato->pivot->qualificacao_id,
                    'polo' => $contato->pivot->polo,
                    'principal' => $contato->pivot->principal,
                ]);
            }

            $processo->responsaveis()->sync(
                $caso->responsaveis()->get()->mapWithKeys(fn ($usuario): array => [$usuario->id => ['papel' => $usuario->pivot->papel]])->all(),
            );

            $caso->update([
                'processo_id' => $processo->id,
                'situacao' => SituacaoCaso::Convertido,
                'convertido_em' => now(),
            ]);

            return $processo;
        });
    }

    /**
     * Caminho 3: processo aberto direto, sem caso. A regra de rateio fica
     * pendente até a seleção do administrador (D18).
     *
     * @param  array<string, mixed>  $dadosProcesso
     */
    public function abrirProcesso(Contato $cliente, array $dadosProcesso): Processo
    {
        return DB::transaction(function () use ($cliente, $dadosProcesso): Processo {
            $processo = Processo::create($dadosProcesso);

            $processo->vincularContato($cliente, $this->qualificacaoCliente(), principal: true);

            return $processo;
        });
    }

    private function qualificacaoCliente(): Qualificacao
    {
        return Qualificacao::query()
            ->where('representa_cliente', true)
            ->where('ativo', true)
            ->orderBy('id')
            ->first()
            ?? throw new LogicException('Cadastre a qualificação "Cliente" (QualificacoesSeeder) antes de abrir casos e processos.');
    }
}
