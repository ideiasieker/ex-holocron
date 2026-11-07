<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\EtapaProcesso;
use App\Enums\EventoCaso;
use App\Enums\FontePublicacao;
use App\Enums\Polo;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Models\Andamento;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Qualificacao;
use App\Models\RegraRateio;
use App\Models\User;
use App\Support\NumeroCnj;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Tela de Processos (núcleo D-55 a D-67, D-17a; D39).
 *
 * - Processo direto nasce do cliente; a regra de rateio fica pendente até a
 *   escolha (D18).
 * - O processo nunca fica sem cliente (D-08).
 * - Andamento manual entra com a fonte "manual"; os automáticos vêm do
 *   DataJud (Fase 4).
 */
class Processos
{
    public function __construct(
        private FluxoJuridico $fluxo,
        private Financeiro $financeiro,
        private Auditoria $auditoria,
        private LinhaDoTempo $linha,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, array{papel: ?string}>  $responsaveis
     */
    /**
     * @param  list<Contato>  $demaisClientes
     * @param  list<Contato>  $outrosEnvolvidos
     */
    public function abrir(Contato $cliente, array $dados, array $responsaveis, ?Qualificacao $qualificacaoCliente = null, array $demaisClientes = [], array $outrosEnvolvidos = [], ?Qualificacao $qualificacaoOutros = null): Processo
    {
        return $this->fluxo->abrirProcesso($cliente, $dados, $responsaveis, $qualificacaoCliente, $demaisClientes, $outrosEnvolvidos, $qualificacaoOutros);
    }

    /**
     * Muda o polo de uma parte e confere de novo o conflito de interesse (D-17a).
     */
    public function alterarPolo(Processo $processo, int $vinculoId, ?Polo $polo): void
    {
        $vinculo = DB::table('processo_contato')->where('processo_id', $processo->id)->where('id', $vinculoId)->first()
            ?? throw new LogicException('Esta parte não está no processo.');

        DB::table('processo_contato')->where('id', $vinculo->id)->update(['polo' => $polo?->value, 'updated_at' => now()]);

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: $processo->getTable(),
            entidadeId: $processo->id,
            entidadeCodigoPublico: $processo->codigo_publico,
            dadosAntes: ['contato_vinculado' => $vinculo->contato_id, 'polo' => $vinculo->polo],
            dadosDepois: ['contato_vinculado' => $vinculo->contato_id, 'polo' => $polo?->value],
        );

    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  array<int, array{papel: ?string}>  $responsaveis
     */
    public function atualizar(Processo $processo, array $dados, array $responsaveis, User $autor): Processo
    {
        return DB::transaction(function () use ($processo, $dados, $responsaveis, $autor): Processo {
            $regraAnterior = $processo->regra_rateio_id;

            // A regra passa pelo Financeiro, que a aplica aos honorários ainda sem regra (D17).
            $novaRegra = $dados['regra_rateio_id'] ?? null;
            unset($dados['regra_rateio_id']);

            $processo->update($dados);
            $processo->responsaveis()->sync($responsaveis);

            if ($novaRegra !== null && (int) $novaRegra !== $regraAnterior) {
                $this->financeiro->selecionarRegra($processo, RegraRateio::query()->findOrFail($novaRegra), $autor);

                DatabaseNotification::query()
                    ->whereNull('read_at')
                    ->where('data->tipo', 'regra_rateio_pendente')
                    ->where('data->processo_id', $processo->id)
                    ->update(['read_at' => now()]);
            }

            return $processo;
        });
    }

    public function vincular(Processo $processo, Contato $contato, Qualificacao $qualificacao, ?Polo $polo): void
    {
        $existe = DB::table('processo_contato')
            ->where('processo_id', $processo->id)
            ->where('contato_id', $contato->id)
            ->where('qualificacao_id', $qualificacao->id)
            ->exists();

        if ($existe) {
            throw new LogicException("{$contato->nome} já está no processo como {$qualificacao->nome}.");
        }

        try {
            $processo->vincularContato($contato, $qualificacao, $polo);
        } catch (UniqueConstraintViolationException) {
            throw new LogicException("{$contato->nome} já está no processo como {$qualificacao->nome}.");
        }
    }

    /**
     * Retira a parte. O processo nunca fica sem cliente (D-08).
     */
    public function desvincular(Processo $processo, int $vinculoId): void
    {
        $vinculo = DB::table('processo_contato')->where('processo_id', $processo->id)->where('id', $vinculoId)->first();

        if ($vinculo === null) {
            throw new LogicException('Esta parte não está no processo.');
        }

        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();
        $outrosClientes = DB::table('processo_contato')
            ->where('processo_id', $processo->id)
            ->where('id', '!=', $vinculo->id)
            ->whereIn('qualificacao_id', $clientes)
            ->exists();

        if (in_array($vinculo->qualificacao_id, $clientes, false) && ! $outrosClientes) {
            throw new LogicException('O processo precisa de pelo menos um cliente. Inclua outro cliente antes de retirar este.');
        }

        DB::transaction(function () use ($processo, $vinculo, $clientes): void {
            DB::table('processo_contato')->where('id', $vinculo->id)->delete();

            // O principal recebe as comunicações: se saiu, o próximo cliente assume.
            if ($vinculo->principal) {
                $proximo = DB::table('processo_contato')
                    ->where('processo_id', $processo->id)
                    ->whereIn('qualificacao_id', $clientes)
                    ->orderBy('id')
                    ->value('id');

                DB::table('processo_contato')->where('id', $proximo)->update(['principal' => true]);
            }

            $this->auditoria->registrar(
                acao: AcaoAuditoria::Editar,
                entidade: $processo->getTable(),
                entidadeId: $processo->id,
                entidadeCodigoPublico: $processo->codigo_publico,
                dadosAntes: ['contato_vinculado' => $vinculo->contato_id, 'qualificacao_id' => $vinculo->qualificacao_id],
            );
        });
    }

    public function registrarAndamento(Processo $processo, Carbon $data, string $descricao, FontePublicacao $fonte = FontePublicacao::Manual): Andamento
    {
        $andamento = new Andamento([
            'processo_id' => $processo->id,
            'data' => $data,
            'descricao' => trim($descricao),
            'fonte' => $fonte,
            'criado_por' => $fonte === FontePublicacao::Manual ? auth()->id() : null,
        ]);

        try {
            $andamento->save();
        } catch (UniqueConstraintViolationException) {
            throw new LogicException('Este andamento já está registrado, com a mesma data e descrição.');
        }

        return $andamento;
    }

    /**
     * Liga um recurso, desdobramento ou apenso ao processo de origem.
     * Cada processo tem uma origem só, e a cadeia não pode voltar a ele.
     */
    public function vincularProcessos(Processo $principal, Processo $vinculado, TipoVinculoProcesso $tipo, ?string $observacao, User $autor): ProcessoVinculo
    {
        if ($principal->is($vinculado)) {
            throw new LogicException('Um processo não pode ser vinculado a ele mesmo.');
        }

        if ($vinculado->vinculoDeOrigem()->exists()) {
            throw new LogicException('Este processo já está vinculado a outro processo de origem. Desfaça o vínculo antes.');
        }

        // Sobe pela origem do principal: se chegar ao vinculado, formaria um ciclo.
        $atual = $principal;
        $passos = 0;

        while (($origem = $atual->vinculoDeOrigem()->first()) !== null && $passos++ < 50) {
            if ((int) $origem->processo_principal_id === $vinculado->id) {
                throw new LogicException('Este vínculo formaria um ciclo: o processo escolhido já é origem do processo atual.');
            }

            $atual = $origem->principal()->firstOrFail();
        }

        return ProcessoVinculo::create([
            'processo_principal_id' => $principal->id,
            'processo_id' => $vinculado->id,
            'tipo' => $tipo,
            'observacao' => filled($observacao) ? trim($observacao) : null,
            'criado_por' => $autor->id,
        ]);
    }

    public function desfazerVinculo(ProcessoVinculo $vinculo): void
    {
        $vinculo->excluir('Vínculo desfeito na ficha do processo.');
    }

    /**
     * Marca ou desmarca o processo como importante para o usuário (núcleo D-31).
     */
    public function alternarImportante(Processo $processo, User $usuario): bool
    {
        $resultado = $processo->marcadoComoImportantePor()->toggle($usuario->id);

        return $resultado['attached'] !== [];
    }

    public function transformarEmProcesso(Processo $processo, ?string $numeroCnj, User $autor): void
    {
        $cnj = filled($numeroCnj) ? (NumeroCnj::normalizar($numeroCnj) ?? $numeroCnj) : null;

        if ($cnj !== null && ! NumeroCnj::valido($cnj)) {
            throw new LogicException('O número CNJ não é válido. Confira os 20 dígitos.');
        }

        if ($cnj !== null && Processo::query()->where('numero_cnj', $cnj)->whereKeyNot($processo->id)->exists()) {
            throw new LogicException('Já existe um processo com este número CNJ.');
        }

        $processo->forceFill([
            'etapa' => EtapaProcesso::EmAndamento,
            'tipo' => $cnj !== null ? TipoProcesso::Judicial : TipoProcesso::Extrajudicial,
            'numero_cnj' => $cnj,
            'data_distribuicao' => $cnj !== null ? $processo->data_distribuicao : now()->toDateString(),
        ])->save();

        $this->linha->registrar($processo, EventoCaso::Protocolado, $cnj !== null ? 'Transformado em processo judicial (CNJ '.NumeroCnj::formatar($cnj).').' : 'Transformado em processo extrajudicial.', $autor);
    }

    public function transformarEmCaso(Processo $processo, User $autor): void
    {
        $processo->forceFill(['etapa' => EtapaProcesso::Fazer, 'motivo_conclusao' => null])->save();

        $this->linha->registrar($processo, EventoCaso::VoltouACaso, 'Transformado em caso.', $autor);
    }
}
