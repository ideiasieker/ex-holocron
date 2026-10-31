<?php

namespace App\Services;

use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Notifications\Aviso;
use App\Support\NumeroCnj;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Conflito de interesse (núcleo D-17, D-17a): o mesmo contato aparece como
 * cliente e como parte contrária. Só alerta, não bloqueia. O alerta lista os
 * processos e casos envolvidos, para análise do responsável.
 *
 * Cada pessoa avisada vê só os processos e casos que pode ver; os demais
 * não aparecem, sem nenhuma informação (D-66).
 */
class ConflitosDeInteresse
{
    public const AVISO = 'conflito_interesse';

    /**
     * Onde o contato é cliente e onde é parte contrária.
     *
     * @return array{cliente: Collection<int, Caso|Processo>, contraria: Collection<int, Caso|Processo>}
     */
    public function envolvimentos(Contato $contato): array
    {
        $clientes = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();
        $contrarias = Qualificacao::withTrashed()->where('parte_contraria', true)->pluck('id')->all();

        $buscar = fn (array $qualificacoes): Collection => $contato->processos()->wherePivotIn('qualificacao_id', $qualificacoes)->get()
            ->concat($contato->casos()->wherePivotIn('qualificacao_id', $qualificacoes)->get())
            ->unique(fn (Model $registro): string => $registro::class.$registro->getKey())
            ->values();

        return [
            'cliente' => $buscar($clientes),
            'contraria' => $buscar($contrarias),
        ];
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
     * Chamado ao vincular o contato a um processo ou caso. Avisa os
     * responsáveis do registro, ou os administradores quando não há.
     */
    public function verificarVinculo(Caso|Processo $registro, Contato $contato, Qualificacao $qualificacao): void
    {
        if (! $qualificacao->representa_cliente && ! $qualificacao->parte_contraria) {
            return;
        }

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
