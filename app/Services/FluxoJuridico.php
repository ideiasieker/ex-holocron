<?php

namespace App\Services;

use App\Enums\EtapaProcesso;
use App\Enums\EventoCaso;
use App\Enums\GatilhoWorkflow;
use App\Enums\NivelAcesso;
use App\Enums\SituacaoProcesso;
use App\Enums\TipoProcesso;
use App\Models\Atendimento;
use App\Models\AtendimentoProposta;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Support\Gatilhos;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Os caminhos do trabalho jurídico, sempre a partir do contato (D39). Não há mais casos: o que era caso
 * é um processo na etapa Fazer, até o protocolo.
 *
 * 1. Contato → Atendimento → Processo (Fazer), pela proposta aceita ou pelo botão do atendimento.
 * 2. Contato → Processo direto.
 */
class FluxoJuridico
{
    public function __construct(private Tarefas $tarefas, private LinhaDoTempo $linha) {}

    /**
     * Aceite da proposta: abre o processo (Fazer) a partir do atendimento e a tarefa "Inicial" de 15 dias
     * corridos para os responsáveis do atendimento (núcleo D-86 a D-89).
     */
    /**
     * @param  list<array{objeto: ?string, area_id: ?int, tarefa: bool}>  $casos  Casos a gerar; sem lista, um caso com os dados do atendimento.
     * @return list<Processo>
     */
    public function aceitarProposta(AtendimentoProposta $proposta, User $autor, array $casos = []): array
    {
        if ($proposta->aceita_em !== null) {
            throw new LogicException('Esta proposta já foi aceita.');
        }

        $casos = $casos !== [] ? $casos : [['objeto' => null, 'area_id' => null, 'tarefa' => true]];

        return DB::transaction(function () use ($proposta, $autor, $casos): array {
            $proposta->update(['aceita_em' => now()]);

            $atendimento = $proposta->atendimento;
            $responsaveis = $atendimento->responsaveis()->pluck('users.id')->all();
            $processos = [];

            foreach ($casos as $caso) {
                $processo = $this->abrirProcessoDoAtendimento($atendimento, $caso['objeto'], $caso['area_id']);
                $this->linha->registrar($processo, EventoCaso::Aceite, "Proposta versão {$proposta->versao} aceita pelo atendimento.", $autor, ['atendimento_id' => $atendimento->id]);

                if ($caso['tarefa']) {
                    $this->tarefas->criarTarefaInicial($processo, $responsaveis !== [] ? $responsaveis : [$autor->id], $autor);
                }

                Gatilhos::disparar(GatilhoWorkflow::PropostaAceita, [
                    'atendimento_id' => $atendimento->id,
                    'processo_id' => $processo->id,
                    'usuario_id' => $autor->id,
                ]);

                $processos[] = $processo;
            }

            return $processos;
        });
    }

    /**
     * Atendimento que vira processo na etapa Fazer. Processo extrajudicial, sem CNJ até o protocolo.
     * A área é obrigatória em novo processo; o contato principal e os responsáveis do atendimento são copiados.
     */
    public function abrirOutroCaso(Atendimento $atendimento, User $autor, ?string $objeto, ?int $areaId, bool $tarefa): Processo
    {
        return DB::transaction(function () use ($atendimento, $autor, $objeto, $areaId, $tarefa): Processo {
            $processo = $this->abrirProcessoDoAtendimento($atendimento, $objeto, $areaId);

            if ($tarefa) {
                $responsaveis = $atendimento->responsaveis()->pluck('users.id')->all();
                $this->tarefas->criarTarefaInicial($processo, $responsaveis !== [] ? $responsaveis : [$autor->id], $autor);
            }

            return $processo;
        });
    }

    public function abrirProcessoDoAtendimento(Atendimento $atendimento, ?string $objeto = null, ?int $areaId = null): Processo
    {
        // D39: um caso gera no máximo um processo.
        if ($atendimento->estaConvertido()) {
            throw new LogicException('Este atendimento já virou processo. Um caso gera no máximo um processo (D39).');
        }

        $cliente = $atendimento->contatoPrincipal() ?? $atendimento->contatos()->first();

        if ($cliente === null) {
            throw new LogicException('O atendimento não tem contato. Todo processo nasce de um contato.');
        }

        $areaId ??= $atendimento->area_id;

        if ($areaId === null) {
            throw new LogicException('Defina a área do atendimento antes de transformá-lo em processo. A área é obrigatória em novo processo.');
        }

        return DB::transaction(function () use ($atendimento, $cliente, $objeto, $areaId): Processo {
            $processo = Processo::create([
                'atendimento_id' => $atendimento->id,
                'tipo' => TipoProcesso::Extrajudicial,
                'objeto' => $objeto ?? $atendimento->descricao,
                'area_id' => $areaId,
                'situacao' => SituacaoProcesso::Ativo,
                'etapa' => EtapaProcesso::Fazer,
                'nivel_acesso' => NivelAcesso::Publico,
            ]);

            $processo->vincularContato($cliente, $this->qualificacaoCliente(), principal: true);
            $processo->responsaveis()->sync($atendimento->responsaveis()->pluck('users.id'));
            $this->linha->registrar($processo, EventoCaso::Aberto, 'Caso aberto a partir do atendimento.', null, ['atendimento_id' => $atendimento->id]);

            return $processo;
        });
    }

    /**
     * Processo aberto direto, sem atendimento.
     *
     * @param  array<string, mixed>  $dadosProcesso
     * @param  list<int>  $responsaveis
     */
    /**
     * Abre o processo com um ou mais clientes e com zero ou mais outros envolvidos.
     *
     * @param  list<Contato>  $demaisClientes  clientes além do principal
     * @param  list<Contato>  $outrosEnvolvidos
     */
    public function abrirProcesso(Contato $cliente, array $dadosProcesso, array $responsaveis = [], ?Qualificacao $qualificacaoCliente = null, array $demaisClientes = [], array $outrosEnvolvidos = [], ?Qualificacao $qualificacaoOutros = null): Processo
    {
        return DB::transaction(function () use ($cliente, $dadosProcesso, $responsaveis, $qualificacaoCliente, $demaisClientes, $outrosEnvolvidos, $qualificacaoOutros): Processo {
            $processo = Processo::create($dadosProcesso);

            $processo->responsaveis()->sync($responsaveis);
            $processo->vincularContato($cliente, $qualificacaoCliente ?? $this->qualificacaoCliente(), principal: true);

            foreach ($demaisClientes as $demais) {
                if ($demais->id !== $cliente->id) {
                    $processo->vincularContato($demais, $this->qualificacaoCliente());
                }
            }

            $qualificacaoOutros ??= Qualificacao::query()->where('nome', 'Outros envolvidos')->where('ativo', true)->firstOrFail();

            foreach ($outrosEnvolvidos as $outro) {
                $processo->vincularContato($outro, $qualificacaoOutros);
            }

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
            ?? throw new LogicException('Cadastre a qualificação "Cliente" (QualificacoesSeeder) antes de abrir processos.');
    }
}
