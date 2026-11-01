<?php

namespace App\Services;

use App\Enums\SituacaoAudiencia;
use App\Models\Audiencia;
use App\Models\User;
use App\Support\AvisosAgenda;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Audiências (núcleo D-11, D-16, D-35, D-86a; D-85a para a remarcação).
 *
 * - Pode ser recorrente: cada ocorrência é uma audiência própria, com
 *   situação individual, ligadas pela mesma série (D-35).
 * - Resultado: realizada, adiada ou cancelada, com o que foi registrado.
 *   Redesignar é remarcar (App\Services\Remarcacoes).
 */
class Audiencias
{
    public const MAXIMO_OCORRENCIAS = 52;

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>  $responsaveis
     * @return Collection<int, Audiencia>
     */
    public function criar(array $dados, array $responsaveis, User $autor, int $ocorrencias = 1, int $intervaloDias = 7): Collection
    {
        if ($responsaveis === []) {
            throw new LogicException('A audiência precisa de pelo menos um responsável.');
        }

        $ocorrencias = max(1, min($ocorrencias, self::MAXIMO_OCORRENCIAS));
        $serie = $ocorrencias > 1 ? (string) Str::uuid() : null;
        $inicio = Carbon::parse($dados['data_hora']);

        return DB::transaction(function () use ($dados, $responsaveis, $autor, $ocorrencias, $intervaloDias, $serie, $inicio): Collection {
            $criadas = collect();

            for ($i = 0; $i < $ocorrencias; $i++) {
                $audiencia = Audiencia::create([
                    ...$dados,
                    'data_hora' => $inicio->copy()->addDays($i * $intervaloDias),
                    'situacao' => SituacaoAudiencia::Designada,
                    'serie' => $serie,
                    'criado_por' => $autor->id,
                ]);
                $audiencia->responsaveis()->sync($responsaveis);
                if ($i === 0) {
                    AvisosAgenda::agenda($audiencia, true, $autor);
                }
                $criadas->push($audiencia);
            }

            return $criadas;
        });
    }

    /**
     * Resultado da audiência (núcleo D-86a).
     */
    public function registrarResultado(Audiencia $audiencia, SituacaoAudiencia $situacao, ?string $resultado): Audiencia
    {
        if (! in_array($situacao, [SituacaoAudiencia::Realizada, SituacaoAudiencia::Adiada, SituacaoAudiencia::Cancelada], true)) {
            throw new LogicException('Para redesignar, use a remarcação.');
        }

        if ($audiencia->situacao !== SituacaoAudiencia::Designada) {
            throw new LogicException('Esta audiência já tem resultado.');
        }

        // Realizada: as anotações são opcionais. Adiada ou cancelada: o motivo é obrigatório.
        if ($situacao !== SituacaoAudiencia::Realizada && blank($resultado)) {
            throw new LogicException('Informe o motivo.');
        }

        $audiencia->update(['situacao' => $situacao, 'resultado' => filled($resultado) ? trim($resultado) : null]);

        return $audiencia;
    }
}
