<?php

namespace App\Services;

use App\Enums\EscopoRegraRateio;
use App\Enums\TipoBeneficiario;
use App\Exceptions\RateioInvalidoException;
use App\Models\Contato;
use App\Models\RegraRateio;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Regras de rateio criadas e editadas no sistema (D11 a D13, D16), só por
 * Administrador ou Advogado Principal (especificação 7.2).
 *
 * - Beneficiário é usuário ou contato externo (D11).
 * - Escopo caso, processo, área ou global (D12); área exige a área.
 * - A soma dos percentuais é exatamente 100.
 * - Mudar a regra não altera lançamentos já congelados (D07).
 */
class RegrasRateio
{
    /**
     * @param  array<string, mixed>  $dados
     * @param  list<array{beneficiario_tipo: TipoBeneficiario|string, beneficiario_id: int, percentual: float|int|string, papel?: ?string}>  $itens
     */
    public function criar(array $dados, array $itens, User $autor): RegraRateio
    {
        $this->exigirPermissao($autor);
        $this->validar($dados, $itens);

        return DB::transaction(function () use ($dados, $itens): RegraRateio {
            $regra = RegraRateio::create($dados);
            $this->gravarItens($regra, $itens);

            return $regra;
        });
    }

    /**
     * Edita a regra inteira (nome, escopo, área, caixa, vigência, salários e beneficiários).
     * Lançamentos já congelados não mudam: a regra vale só para os próximos.
     *
     * @param  array<string, mixed>  $dados
     * @param  list<array<string, mixed>>  $itens
     */
    public function atualizar(RegraRateio $regra, array $dados, array $itens, User $autor): RegraRateio
    {
        $this->exigirPermissao($autor);
        $this->validar($dados, $itens);

        return DB::transaction(function () use ($regra, $dados, $itens): RegraRateio {
            $regra->update($dados);
            $regra->itens()->get()->each->delete();
            $this->gravarItens($regra, $itens);

            return $regra;
        });
    }

    /**
     * @param  list<array{beneficiario_tipo: TipoBeneficiario|string, beneficiario_id: int, percentual: float|int|string, papel?: ?string}>  $itens
     */
    public function substituirItens(RegraRateio $regra, array $itens, User $autor): RegraRateio
    {
        $this->exigirPermissao($autor);
        $this->validar(['escopo' => $regra->escopo, 'area_id' => $regra->area_id, 'caixa_id' => $regra->caixa_id], $itens);

        return DB::transaction(function () use ($regra, $itens): RegraRateio {
            $regra->itens()->get()->each->delete();
            $this->gravarItens($regra, $itens);

            return $regra;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<array<string, mixed>>  $itens
     */
    private function validar(array $dados, array $itens): void
    {
        $escopo = $dados['escopo'] instanceof EscopoRegraRateio ? $dados['escopo'] : EscopoRegraRateio::tryFrom((string) ($dados['escopo'] ?? ''));

        if ($escopo === null) {
            throw new RateioInvalidoException('Escolha o escopo da regra: caso, processo, área ou global (D12).');
        }

        if ($escopo === EscopoRegraRateio::Caixa && empty($dados['caixa_id'] ?? null)) {
            throw new RateioInvalidoException('Regra por caixa precisa do caixa.');
        }

        if ($escopo === EscopoRegraRateio::Area && empty($dados['area_id'])) {
            throw new RateioInvalidoException('Regra por área precisa da área (D16).');
        }

        if ($itens === []) {
            throw new RateioInvalidoException('A regra precisa de pelo menos um beneficiário.');
        }

        $centesimos = 0;
        $vistos = [];

        foreach ($itens as $item) {
            $tipo = $item['beneficiario_tipo'] instanceof TipoBeneficiario ? $item['beneficiario_tipo'] : TipoBeneficiario::from($item['beneficiario_tipo']);

            if ($tipo === TipoBeneficiario::Responsavel) {
                if (isset($vistos['responsavel'])) {
                    throw new RateioInvalidoException('A regra pode ter só uma linha de responsável do processo.');
                }

                if (($item['piso_mensal'] ?? null) !== null) {
                    throw new RateioInvalidoException('A garantia mensal não se aplica ao responsável do processo: escolha um usuário.');
                }
            } else {
                $chave = $tipo->value.':'.$item['beneficiario_id'];

                if (isset($vistos[$chave])) {
                    throw new RateioInvalidoException('O mesmo beneficiário aparece duas vezes na regra.');
                }

                $existe = $tipo === TipoBeneficiario::Usuario
                    ? User::query()->whereKey($item['beneficiario_id'])->exists()
                    : Contato::query()->whereKey($item['beneficiario_id'])->exists();

                if (! $existe) {
                    throw new RateioInvalidoException("Beneficiário não encontrado ({$tipo->rotulo()} #{$item['beneficiario_id']}).");
                }

                if (($item['piso_mensal'] ?? null) !== null && ($item['caixa_piso_id'] ?? null) === null) {
                    throw new RateioInvalidoException('Quando há garantia mensal, escolha o caixa que paga a diferença.');
                }
            }

            $percentual = (int) round(((float) $item['percentual']) * 100);

            if ($percentual <= 0) {
                throw new RateioInvalidoException('Cada percentual precisa ser maior que zero.');
            }

            $vistos[$tipo === TipoBeneficiario::Responsavel ? 'responsavel' : $tipo->value.':'.$item['beneficiario_id']] = true;
            $centesimos += $percentual;
        }

        if ($centesimos !== 10000) {
            throw new RateioInvalidoException(sprintf('A soma dos percentuais precisa ser 100%%. Está em %s%%.', number_format($centesimos / 100, 2, ',', '.')));
        }
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     */
    private function gravarItens(RegraRateio $regra, array $itens): void
    {
        foreach ($itens as $item) {
            $regra->itens()->create([
                'beneficiario_tipo' => $item['beneficiario_tipo'],
                'beneficiario_id' => $item['beneficiario_id'] ?? null,
                'percentual' => $item['percentual'],
                'piso_mensal' => $item['piso_mensal'] ?? null,
                'caixa_piso_id' => $item['caixa_piso_id'] ?? null,
            ]);
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirPermissao(User $autor): void
    {
        if (Gate::forUser($autor)->denies('gerir-regras-rateio')) {
            throw new AuthorizationException('Só Administrador, Advogado Principal ou Financeiro cria e edita regras de rateio (D51).');
        }
    }
}
