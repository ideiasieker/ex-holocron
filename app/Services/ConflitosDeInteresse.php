<?php

namespace App\Services;

use App\Enums\Polo;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Notifications\Aviso;
use App\Support\NumeroCnj;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Conflito de interesse (núcleo D-17, D-17a): o mesmo contato é cliente em um
 * processo ou caso e está contra um cliente nosso em outro. Só alerta, não
 * bloqueia. O alerta lista os processos e casos, para análise do responsável.
 *
 * Parte contrária (decisão do administrador em 30/10/2026): quem está no polo
 * oposto ao do cliente do registro, ou quem tem uma qualificação marcada como
 * parte contrária (sem polo). O polo do cliente é o do vínculo de cliente ou,
 * se vazio, o do termo dele no mesmo registro (ex.: Cliente e Réu). Com o
 * polo do cliente desconhecido, quem está num polo conta como contrário.
 *
 * Cada pessoa avisada vê só os processos e casos que pode ver; os demais
 * não aparecem, sem nenhuma informação (D-66).
 */
class ConflitosDeInteresse
{
    public const AVISO = 'conflito_interesse';

    private const POLOS_OPOSTOS = [Polo::Ativo->value, Polo::Passivo->value];

    /**
     * Onde o contato é cliente e onde é parte contrária.
     *
     * @return array{cliente: Collection<int, Caso|Processo>, contraria: Collection<int, Caso|Processo>}
     */
    public function envolvimentos(Contato $contato): array
    {
        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();

        $comoCliente = $contato->processos()->wherePivotIn('qualificacao_id', $clientes)->get()
            ->concat($contato->casos()->wherePivotIn('qualificacao_id', $clientes)->get())
            ->unique(fn (Model $registro): string => $registro::class.$registro->getKey())
            ->values();

        $contra = Processo::query()->whereIn('id', $this->registrosContra($contato, 'processo_contato', 'processo_id', $clientes))->get()
            ->concat(Caso::query()->whereIn('id', $this->registrosContra($contato, 'caso_contato', 'caso_id', $clientes))->get())
            ->values();

        return ['cliente' => $comoCliente, 'contraria' => $contra];
    }

    /**
     * Ids dos processos ou casos em que o contato está contra o cliente.
     *
     * @param  list<int>  $clientes  qualificações de cliente
     * @return list<int>
     */
    private function registrosContra(Contato $contato, string $tabela, string $chave, array $clientes): array
    {
        $sempreContrarias = Qualificacao::withTrashed()->where('parte_contraria', true)->pluck('id')->all();
        $ids = [];

        foreach (DB::table($tabela)->where('contato_id', $contato->id)->get()->groupBy($chave) as $registroId => $meusVinculos) {
            // Onde ele é cliente, não é contrário.
            if ($meusVinculos->contains(fn (object $vinculo): bool => in_array($vinculo->qualificacao_id, $clientes, false))) {
                continue;
            }

            $todos = DB::table($tabela)->where($chave, $registroId)->get();
            $polosDosClientes = $todos
                ->filter(fn (object $vinculo): bool => in_array($vinculo->qualificacao_id, $clientes, false))
                ->map(fn (object $vinculoCliente): ?string => $vinculoCliente->polo ?? $todos
                    ->where('contato_id', $vinculoCliente->contato_id)
                    ->whereIn('polo', self::POLOS_OPOSTOS)
                    ->first()?->polo)
                ->values();

            if ($polosDosClientes->isEmpty()) {
                continue;
            }

            $contra = $meusVinculos->contains(function (object $vinculo) use ($sempreContrarias, $polosDosClientes): bool {
                if (in_array($vinculo->qualificacao_id, $sempreContrarias, false)) {
                    return true;
                }

                if (! in_array($vinculo->polo, self::POLOS_OPOSTOS, true)) {
                    return false;
                }

                return $polosDosClientes->contains(fn (?string $poloCliente): bool => $poloCliente === null || (in_array($poloCliente, self::POLOS_OPOSTOS, true) && $poloCliente !== $vinculo->polo));
            });

            if ($contra) {
                $ids[] = (int) $registroId;
            }
        }

        return $ids;
    }

    public function temConflito(Contato $contato): bool
    {
        $envolvimentos = $this->envolvimentos($contato);

        return $envolvimentos['cliente']->isNotEmpty() && $envolvimentos['contraria']->isNotEmpty();
    }

    /**
     * O conflito como o usuário pode vê-lo: processo ou caso que ele não pode
     * ver não aparece, sem nenhuma informação (D-66). Sem os dois lados
     * visíveis, não há alerta para ele.
     *
     * @return array{cliente: string, contraria: string}|null
     */
    public function alertaPara(Contato $contato, User $usuario): ?array
    {
        $envolvimentos = $this->envolvimentos($contato);
        $visiveis = fn (Collection $registros): Collection => $registros->filter(fn (Model $registro): bool => $registro->visivelPara($usuario))->values();

        $cliente = $visiveis($envolvimentos['cliente']);
        $contraria = $visiveis($envolvimentos['contraria']);

        if ($cliente->isEmpty() || $contraria->isEmpty()) {
            return null;
        }

        return [
            'cliente' => $cliente->map(fn (Model $registro): string => $this->nome($registro))->implode('; '),
            'contraria' => $contraria->map(fn (Model $registro): string => $this->nome($registro))->implode('; '),
        ];
    }

    /**
     * Chamado ao vincular um contato ou mudar o polo dele. Confere o contato
     * e, quando ele entra como cliente, também os demais do registro. Avisa os
     * responsáveis do registro, ou os administradores quando não há.
     */
    public function verificarVinculo(Caso|Processo $registro, Contato $contato, Qualificacao $qualificacao, ?Polo $polo = null): void
    {
        $polo ??= $qualificacao->polo;
        $relevante = $qualificacao->representa_cliente
            || $qualificacao->parte_contraria
            || in_array($polo?->value, self::POLOS_OPOSTOS, true);

        if (! $relevante) {
            return;
        }

        $contatos = $qualificacao->representa_cliente
            ? $registro->contatos()->get()->unique('id')
            : collect([$contato]);

        foreach ($contatos as $verificado) {
            $this->avisar($registro, $verificado);
        }
    }

    private function avisar(Caso|Processo $registro, Contato $contato): void
    {
        if (! $this->temConflito($contato)) {
            return;
        }

        $destinatarios = $registro->responsaveis()->where('ativo', true)->get();

        if ($destinatarios->isEmpty()) {
            $destinatarios = User::query()->where('ativo', true)->where('perfil', 'administrador')->get();
        }

        foreach ($destinatarios as $usuario) {
            $alerta = $this->alertaPara($contato, $usuario);

            if ($alerta === null) {
                continue;
            }

            $usuario->notify(new Aviso(
                self::AVISO,
                'Possível conflito de interesse',
                "{$contato->nome} aparece como cliente ({$alerta['cliente']}) e como parte contrária ({$alerta['contraria']}). Analise. O vínculo foi mantido.",
                [
                    'contato_id' => $contato->id,
                    $registro instanceof Processo ? 'processo_id' : 'caso_id' => $registro->id,
                ],
            ));
        }
    }

    public function nome(Caso|Processo $registro): string
    {
        if ($registro instanceof Processo) {
            return 'processo '.(NumeroCnj::formatar($registro->numero_cnj) ?? 'extrajudicial '.Str::limit((string) $registro->objeto, 40));
        }

        return 'caso '.Str::limit($registro->descricao, 40);
    }
}
