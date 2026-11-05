<?php

namespace App\Services;

use App\Models\CategoriaLancamento;
use App\Models\Lancamento;
use App\Models\RegraRetencao;
use App\Models\TransferenciaCaixa;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Regras de retenção percentual. Ao lançar uma receita, cada regra vigente retém o percentual
 * e transfere o valor, já aprovado, do caixa da receita para o caixa de destino.
 * Lançamentos antigos não mudam.
 */
class RegrasRetencao
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados, User $autor): RegraRetencao
    {
        $this->exigirPermissao($autor);
        $this->validar($dados);

        return RegraRetencao::create([...$dados, 'criado_por' => $autor->id]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(RegraRetencao $regra, array $dados, User $autor): RegraRetencao
    {
        $this->exigirPermissao($autor);
        $this->validar([...$regra->only(['percentual', 'caixa_destino_id', 'vigencia_inicio', 'vigencia_fim']), ...$dados]);

        $regra->update($dados);

        return $regra;
    }

    /**
     * Aplica as regras vigentes a um lançamento de receita recém-lançado.
     */
    public function aplicar(Lancamento $lancamento): void
    {
        if ($lancamento->tipo?->value !== 'receita' || $lancamento->caixa_id === null) {
            return;
        }

        $data = Carbon::parse($lancamento->data_competencia ?? $lancamento->data_vencimento ?? today());

        RegraRetencao::query()
            ->where('ativo', true)
            ->whereDate('vigencia_inicio', '<=', $data)
            ->where(fn ($consulta) => $consulta->whereNull('vigencia_fim')->orWhereDate('vigencia_fim', '>=', $data))
            ->get()
            ->each(function (RegraRetencao $regra) use ($lancamento, $data): void {
                if ($regra->caixa_destino_id === $lancamento->caixa_id) {
                    return;
                }

                if ($regra->excluir_salarios && $this->ehSalario($lancamento)) {
                    return;
                }

                $valor = round((float) $lancamento->valor * (float) $regra->percentual / 100, 2);

                if ($valor <= 0) {
                    return;
                }

                TransferenciaCaixa::query()->create([
                    'caixa_origem_id' => $lancamento->caixa_id,
                    'caixa_destino_id' => $regra->caixa_destino_id,
                    'valor' => $valor,
                    'data' => $data->toDateString(),
                    'descricao' => "Retenção de {$regra->percentual}% ({$regra->nome}) sobre \"{$lancamento->descricao}\"",
                    'situacao' => TransferenciaCaixa::APROVADA,
                    'solicitado_por' => $lancamento->criado_por,
                    'decidido_por' => $lancamento->criado_por,
                    'decidido_em' => now(),
                    'lancamento_retencao_id' => $lancamento->id,
                ]);
            });
    }

    private function ehSalario(Lancamento $lancamento): bool
    {
        return filled($lancamento->categoria)
            && CategoriaLancamento::query()->where('nome', $lancamento->categoria)->where('eh_salario', true)->exists();
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function validar(array $dados): void
    {
        $percentual = (float) ($dados['percentual'] ?? 0);

        if ($percentual <= 0 || $percentual > 100) {
            throw ValidationException::withMessages(['percentual' => 'O percentual deve ser maior que zero e até 100.']);
        }

        if (empty($dados['caixa_destino_id'] ?? null)) {
            throw ValidationException::withMessages(['caixa_destino_id' => 'Escolha o caixa de destino da retenção.']);
        }

        if (! empty($dados['vigencia_fim'] ?? null) && Carbon::parse($dados['vigencia_fim'])->lt(Carbon::parse($dados['vigencia_inicio']))) {
            throw ValidationException::withMessages(['vigencia_fim' => 'O fim da vigência não pode ser antes do início.']);
        }
    }

    private function exigirPermissao(User $autor): void
    {
        if (Gate::forUser($autor)->denies('gerir-regras-rateio')) {
            throw new AuthorizationException('Só quem gere regras de rateio cria ou altera regras de retenção.');
        }
    }
}
