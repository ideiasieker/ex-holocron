<?php

namespace App\Services;

use App\Enums\EtapaProcesso;
use App\Enums\EventoCaso;
use App\Enums\GatilhoWorkflow;
use App\Enums\NivelAcesso;
use App\Enums\Polo;
use App\Enums\SituacaoCaso;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoProcesso;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Support\Gatilhos;
use Illuminate\Support\Facades\Auth;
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
 * registra a conversão no histórico, com autor, data e hora (D40). A situação
 * do caso não muda.
 */
class FluxoJuridico
{
    public function __construct(private Tarefas $tarefas) {}

    /**
     * Aceite da proposta: cria o caso a partir do atendimento e a tarefa
     * "Inicial" de 15 dias corridos para os responsáveis do atendimento
     * (núcleo D-86 a D-89).
     */
    public function aceitarProposta(AtendimentoProposta $proposta, User $autor): Caso
    {
        if ($proposta->aceita_em !== null) {
            throw new LogicException('Esta proposta já foi aceita.');
        }

        return DB::transaction(function () use ($proposta, $autor): Caso {
            $proposta->update(['aceita_em' => now()]);

            $atendimento = $proposta->atendimento;
            $caso = $this->abrirCasoDoAtendimento($atendimento);

            $responsaveis = $atendimento->responsaveis()->pluck('users.id')->all();
            $this->tarefas->criarTarefaInicial($caso, $responsaveis !== [] ? $responsaveis : [$autor->id], $autor);

            Gatilhos::disparar(GatilhoWorkflow::PropostaAceita, [
                'atendimento_id' => $atendimento->id,
                'caso_id' => $caso->id,
                'usuario_id' => $autor->id,
            ]);

            return $caso;
        });
    }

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
            $caso->registrarNoHistorico(EventoCaso::Aberto, 'Caso aberto a partir do atendimento.', ['atendimento_id' => $atendimento->id]);

            return $caso;
        });
    }

    /**
     * Atendimento que vira processo na etapa Fazer. Processo extrajudicial, sem CNJ até o protocolo.
     * A área é obrigatória em novo processo; o contato principal e os responsáveis do atendimento são copiados.
     */
    public function abrirProcessoDoAtendimento(Atendimento $atendimento): Processo
    {
        $cliente = $atendimento->contatoPrincipal() ?? $atendimento->contatos()->first();

        if ($cliente === null) {
            throw new LogicException('O atendimento não tem contato. Todo processo nasce de um contato.');
        }

        if ($atendimento->area_id === null) {
            throw new LogicException('Defina a área do atendimento antes de transformá-lo em processo. A área é obrigatória em novo processo.');
        }

        return DB::transaction(function () use ($atendimento, $cliente): Processo {
            $processo = Processo::create([
                'tipo' => TipoProcesso::Extrajudicial,
                'objeto' => $atendimento->descricao,
                'area_id' => $atendimento->area_id,
                'situacao' => SituacaoProcesso::Ativo,
                'etapa' => EtapaProcesso::Fazer,
                'nivel_acesso' => NivelAcesso::Publico,
            ]);

            $processo->vincularContato($cliente, $this->qualificacaoCliente(), principal: true);
            $processo->responsaveis()->sync($atendimento->responsaveis()->pluck('users.id'));

            return $processo;
        });
    }

    /**
     * Caminho 2: caso aberto direto, sem atendimento (D-69).
     *
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     */
    public function abrirCaso(Contato $cliente, string $descricao, array $dados = [], array $responsaveis = [], ?Polo $poloCliente = null): Caso
    {
        return DB::transaction(function () use ($cliente, $descricao, $dados, $responsaveis, $poloCliente): Caso {
            $caso = Caso::create([
                ...$dados,
                'descricao' => $descricao,
                'situacao' => SituacaoCaso::Aberto,
            ]);

            $caso->responsaveis()->sync($responsaveis);
            $caso->vincularContato($cliente, $this->qualificacaoCliente(), $poloCliente, principal: true);
            $caso->registrarNoHistorico(EventoCaso::Aberto, 'Caso aberto direto, sem atendimento.');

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
                'convertido_em' => now(),
                'convertido_por' => Auth::id(),
            ]);

            $caso->registrarNoHistorico(
                EventoCaso::ConvertidoEmProcesso,
                'Caso convertido no processo '.($processo->numeroCnjFormatado() ?? $processo->codigo_publico).'.',
                ['processo_id' => $processo->id, 'processo_codigo_publico' => $processo->codigo_publico],
            );

            Gatilhos::disparar(GatilhoWorkflow::CasoConvertido, ['caso_id' => $caso->id, 'processo_id' => $processo->id]);

            return $processo;
        });
    }

    /**
     * Caminho 3: processo aberto direto, sem caso. A regra de rateio fica
     * pendente até a seleção do administrador (D18).
     *
     * @param  array<string, mixed>  $dadosProcesso
     * @param  array<int, array{papel?: ?string}>  $responsaveis  id do usuário => papel
     */
    public function abrirProcesso(Contato $cliente, array $dadosProcesso, array $responsaveis = [], ?Polo $poloCliente = null): Processo
    {
        return DB::transaction(function () use ($cliente, $dadosProcesso, $responsaveis, $poloCliente): Processo {
            $processo = Processo::create($dadosProcesso);

            $processo->responsaveis()->sync($responsaveis);
            $processo->vincularContato($cliente, $this->qualificacaoCliente(), $poloCliente, principal: true);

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
