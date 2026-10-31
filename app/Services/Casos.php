<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\EventoCaso;
use App\Enums\Polo;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Qualificacao;
use App\Models\RegraRateio;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Tela de Casos (núcleo D-68 a D-76; D39, D40).
 *
 * - Caso aberto direto tem o cliente como contato principal (D-69).
 * - Mudança de situação e de envolvidos vai para o histórico (D40).
 * - O caso nunca fica sem cliente (D-68).
 * - Escolhida a regra de rateio, o aviso de regra pendente sai dos não lidos (D17).
 */
class Casos
{
    public function __construct(
        private FluxoJuridico $fluxo,
        private Financeiro $financeiro,
        private Auditoria $auditoria,
        private ConflitosDeInteresse $conflitos,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     */
    public function abrir(Contato $cliente, array $dados, array $responsaveis, ?Polo $poloCliente = null): Caso
    {
        return DB::transaction(function () use ($cliente, $dados, $responsaveis, $poloCliente): Caso {
            $descricao = $dados['descricao'];
            unset($dados['descricao']);

            return $this->fluxo->abrirCaso($cliente, $descricao, $dados, $responsaveis, $poloCliente);
        });
    }

    /**
     * Muda o polo de um envolvido e confere de novo o conflito de interesse (D-17a).
     */
    public function alterarPolo(Caso $caso, int $vinculoId, ?Polo $polo): void
    {
        $vinculo = DB::table('caso_contato')->where('caso_id', $caso->id)->where('id', $vinculoId)->first()
            ?? throw new LogicException('Este envolvido não está no caso.');

        DB::table('caso_contato')->where('id', $vinculo->id)->update(['polo' => $polo?->value, 'updated_at' => now()]);

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Editar,
            entidade: $caso->getTable(),
            entidadeId: $caso->id,
            entidadeCodigoPublico: $caso->codigo_publico,
            dadosAntes: ['contato_vinculado' => $vinculo->contato_id, 'polo' => $vinculo->polo],
            dadosDepois: ['contato_vinculado' => $vinculo->contato_id, 'polo' => $polo?->value],
        );

        $this->conflitos->verificarVinculo(
            $caso,
            Contato::withTrashed()->findOrFail($vinculo->contato_id),
            Qualificacao::withTrashed()->findOrFail($vinculo->qualificacao_id),
            $polo,
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     */
    public function atualizar(Caso $caso, array $dados, array $responsaveis, User $autor): Caso
    {
        return DB::transaction(function () use ($caso, $dados, $responsaveis, $autor): Caso {
            $situacaoAnterior = $caso->situacao;
            $regraAnterior = $caso->regra_rateio_id;

            // A regra passa pelo Financeiro, que a aplica aos honorários ainda sem regra (D17).
            // Escolhida, não volta a ficar pendente.
            $novaRegra = $dados['regra_rateio_id'] ?? null;
            unset($dados['regra_rateio_id']);

            $caso->update($dados);

            if ($novaRegra !== null && (int) $novaRegra !== $regraAnterior) {
                $this->financeiro->selecionarRegra($caso, RegraRateio::query()->findOrFail($novaRegra), $autor);
            }

            // Mantém o papel de quem continua responsável.
            $papeis = $caso->responsaveis()->get()->mapWithKeys(fn ($usuario): array => [$usuario->id => $usuario->pivot->papel]);
            $caso->responsaveis()->sync(collect($responsaveis)->mapWithKeys(fn (int $id): array => [$id => ['papel' => $papeis[$id] ?? null]])->all());

            if ($caso->situacao !== $situacaoAnterior) {
                $caso->registrarNoHistorico(
                    EventoCaso::SituacaoAlterada,
                    "Situação: {$situacaoAnterior->rotulo()} → {$caso->situacao->rotulo()}.",
                    ['de' => $situacaoAnterior->value, 'para' => $caso->situacao->value],
                );
            }

            if ($regraAnterior === null && $caso->regra_rateio_id !== null) {
                DatabaseNotification::query()
                    ->whereNull('read_at')
                    ->where('data->tipo', 'regra_rateio_pendente')
                    ->where('data->caso_id', $caso->id)
                    ->update(['read_at' => now()]);
            }

            return $caso;
        });
    }

    public function vincular(Caso $caso, Contato $contato, Qualificacao $qualificacao, ?Polo $polo): void
    {
        $existe = $caso->contatos()
            ->wherePivot('contato_id', $contato->id)
            ->wherePivot('qualificacao_id', $qualificacao->id)
            ->exists();

        if ($existe) {
            throw new LogicException("{$contato->nome} já está no caso como {$qualificacao->nome}.");
        }

        DB::transaction(function () use ($caso, $contato, $qualificacao, $polo): void {
            $caso->vincularContato($contato, $qualificacao, $polo);
            $caso->registrarNoHistorico(
                EventoCaso::ContatoVinculado,
                "{$contato->nome} incluído como {$qualificacao->nome}.",
                ['contato_id' => $contato->id, 'qualificacao_id' => $qualificacao->id],
            );
        });
    }

    /**
     * Retira o envolvido. O caso nunca fica sem cliente (D-68).
     */
    public function desvincular(Caso $caso, int $vinculoId): void
    {
        $vinculo = DB::table('caso_contato')->where('caso_id', $caso->id)->where('id', $vinculoId)->first();

        if ($vinculo === null) {
            throw new LogicException('Este envolvido não está no caso.');
        }

        $clientes = Qualificacao::query()->where('representa_cliente', true)->pluck('id')->all();
        $outrosClientes = DB::table('caso_contato')
            ->where('caso_id', $caso->id)
            ->where('id', '!=', $vinculo->id)
            ->whereIn('qualificacao_id', $clientes)
            ->exists();

        if (in_array($vinculo->qualificacao_id, $clientes, false) && ! $outrosClientes) {
            throw new LogicException('O caso precisa de pelo menos um cliente. Inclua outro cliente antes de retirar este.');
        }

        $contato = Contato::withTrashed()->find($vinculo->contato_id);
        $qualificacao = Qualificacao::withTrashed()->find($vinculo->qualificacao_id);

        DB::transaction(function () use ($caso, $vinculo, $contato, $qualificacao, $clientes): void {
            DB::table('caso_contato')->where('id', $vinculo->id)->delete();

            // O principal recebe as comunicações: se saiu, o próximo cliente assume.
            if ($vinculo->principal) {
                $proximo = DB::table('caso_contato')
                    ->where('caso_id', $caso->id)
                    ->whereIn('qualificacao_id', $clientes)
                    ->orderBy('id')
                    ->value('id');

                DB::table('caso_contato')->where('id', $proximo)->update(['principal' => true]);
            }

            $this->auditoria->registrar(
                acao: AcaoAuditoria::Editar,
                entidade: $caso->getTable(),
                entidadeId: $caso->id,
                entidadeCodigoPublico: $caso->codigo_publico,
                dadosAntes: ['contato_vinculado' => $vinculo->contato_id, 'qualificacao' => $qualificacao?->nome],
            );

            $caso->registrarNoHistorico(
                EventoCaso::ContatoDesvinculado,
                "{$contato?->nome} retirado ({$qualificacao?->nome}).",
                ['contato_id' => $vinculo->contato_id, 'qualificacao_id' => $vinculo->qualificacao_id],
            );
        });
    }
}
