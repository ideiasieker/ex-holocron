<?php

namespace App\Services;

use App\Enums\EventoCaso;
use App\Models\Processo;
use App\Models\ProcessoLinhaTempo;
use App\Models\User;

/**
 * Único ponto de gravação da linha do tempo do processo (histórico com data, hora e autor).
 */
class LinhaDoTempo
{
    /**
     * @param  array<string, mixed>|null  $dados
     */
    public function registrar(Processo $processo, EventoCaso $tipo, string $descricao, ?User $usuario = null, ?array $dados = null): ProcessoLinhaTempo
    {
        return ProcessoLinhaTempo::query()->create([
            'processo_id' => $processo->id,
            'tipo' => $tipo,
            'descricao' => $descricao,
            'dados' => $dados,
            'usuario_id' => $usuario?->id,
            'ocorrido_em' => now(),
        ]);
    }
}
