<?php

namespace App\Services;

use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Evento;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Support\NumeroCnj;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Aplica no Holocron as correções do plano gerado a partir dos arquivos do Astrea (o Astrea é a referência).
 *
 * Cada item do plano: entidade (processo ou tarefa), id no Holocron, código no Astrea, mudanças e se é manual.
 * Itens manuais (ex.: números repetidos no Astrea) só são aplicados se forem aprovados explicitamente.
 * Nunca apaga nada; só preenche ou troca os valores listados.
 */
class CorrecoesAstrea
{
    /**
     * Confere cada item sem gravar nada.
     *
     * @param  list<array<string, mixed>>  $plano
     * @return list<array{chave: string, entidade: string, id: int, codigo: string, manual: bool, descricao: string, status: string}>
     */
    public function analisar(array $plano): array
    {
        return array_map(fn (array $item): array => $this->analisarItem($item), $plano);
    }

    /**
     * Aplica os itens aprovados. Retorna quantos foram gravados e os que foram recusados, com o motivo.
     *
     * @param  list<array<string, mixed>>  $plano
     * @param  list<string>  $aprovados  chaves aprovadas (ver analisar)
     * @return array{aplicados: int, ignorados: list<array{chave: string, motivo: string}>}
     */
    public function aplicar(array $plano, array $aprovados): array
    {
        $aplicados = 0;
        $ignorados = [];

        foreach ($plano as $item) {
            $analise = $this->analisarItem($item);
            $chave = $analise['chave'];

            if ($analise['status'] !== 'aplicavel') {
                $ignorados[] = ['chave' => $chave, 'motivo' => $analise['status']];

                continue;
            }

            if ($analise['manual'] && ! in_array($chave, $aprovados, true)) {
                $ignorados[] = ['chave' => $chave, 'motivo' => 'não aprovado (manual)'];

                continue;
            }

            try {
                DB::transaction(fn () => $this->gravar($item));
                $aplicados++;
            } catch (Throwable $erro) {
                $ignorados[] = ['chave' => $chave, 'motivo' => 'erro ao gravar: '.mb_substr($erro->getMessage(), 0, 160)];
            }
        }

        return ['aplicados' => $aplicados, 'ignorados' => $ignorados];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{chave: string, entidade: string, id: int, codigo: string, manual: bool, descricao: string, status: string}
     */
    private function analisarItem(array $item): array
    {
        $entidade = (string) $item['entidade'];
        $id = (int) $item['id'];
        $mudancas = (array) $item['mudancas'];
        $chave = $entidade.':'.$id.':'.implode(',', array_keys($mudancas));
        $base = ['chave' => $chave, 'entidade' => $entidade, 'id' => $id, 'codigo' => (string) ($item['codigo_astrea'] ?? ''), 'manual' => (bool) ($item['manual'] ?? false), 'descricao' => $this->descrever($mudancas), 'status' => 'aplicavel'];

        $registro = match ($entidade) {
            'processo' => Processo::query()->find($id),
            'tarefa' => Tarefa::query()->find($id),
            'audiencia' => Audiencia::query()->find($id),
            'evento' => Evento::query()->find($id),
            default => null,
        };

        if ($registro === null) {
            return [...$base, 'status' => 'registro não encontrado no Holocron'];
        }

        // Situação de audiência e evento: só valores que existem no Holocron.
        if (isset($mudancas['situacao'])) {
            $enum = match ($entidade) {
                'audiencia' => SituacaoAudiencia::class,
                'evento' => SituacaoEvento::class,
                default => null,
            };

            if ($enum === null) {
                return [...$base, 'status' => 'situação não se aplica a este tipo'];
            }

            if ($enum::tryFrom((string) $mudancas['situacao']) === null) {
                return [...$base, 'status' => 'situação inválida'];
            }

            if ((string) $registro->situacao?->value === (string) $mudancas['situacao']) {
                return [...$base, 'status' => 'já está nesta situação'];
            }
        }

        if (isset($mudancas['numero_cnj'])) {
            if (! NumeroCnj::valido((string) $mudancas['numero_cnj'])) {
                return [...$base, 'status' => 'CNJ inválido (dígitos verificadores)'];
            }

            $ocupado = Processo::query()->withTrashed()->where('numero_cnj', (string) $mudancas['numero_cnj'])->where('id', '!=', $id)->exists();

            if ($ocupado) {
                return [...$base, 'status' => 'número CNJ já usado por outro processo'];
            }
        }

        if (isset($mudancas['caso_id']) && ! Caso::query()->whereKey((int) $mudancas['caso_id'])->exists()) {
            return [...$base, 'status' => 'caso não encontrado'];
        }

        if (isset($mudancas['processo_id']) && ! Processo::query()->whereKey((int) $mudancas['processo_id'])->exists()) {
            return [...$base, 'status' => 'processo não encontrado'];
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function gravar(array $item): void
    {
        $mudancas = (array) $item['mudancas'];

        $modelo = match ($item['entidade']) {
            'processo' => Processo::class,
            'tarefa' => Tarefa::class,
            'audiencia' => Audiencia::class,
            'evento' => Evento::class,
            default => throw new \LogicException('Entidade desconhecida: '.$item['entidade']),
        };

        $modelo::query()->whereKey((int) $item['id'])->firstOrFail()->update($mudancas);
    }

    /**
     * @param  array<string, mixed>  $mudancas
     */
    private function descrever(array $mudancas): string
    {
        return collect($mudancas)->map(fn ($valor, $campo): string => "{$campo} → {$valor}")->implode('; ');
    }
}
