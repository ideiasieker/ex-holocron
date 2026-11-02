<?php

namespace App\Support;

use App\Models\PreferenciaVisual;
use App\Models\User;

/**
 * Blocos da tela inicial. Cada usuário escolhe a ordem e quais blocos aparecem.
 */
final class PainelInicial
{
    /** @var array<string, string> */
    public const BLOCOS = [
        'indicadores' => 'Indicadores',
        'atividades' => 'Minhas atividades',
        'atividades_escritorio' => 'Atividades (minhas ou do escritório)',
        'atalhos' => 'Atalhos',
        'proximos' => 'Próximos 7 dias',
        'atrasados' => 'Atrasados',
        'movimentacoes' => 'Movimentações recentes',
        'notificacoes' => 'Notificações',
    ];

    /**
     * Blocos na ordem do usuário, com a indicação de visível. Blocos novos entram no fim, visíveis.
     *
     * @return list<array{chave: string, rotulo: string, visivel: bool}>
     */
    public static function ordem(?User $usuario): array
    {
        $salvo = $usuario ? PreferenciaVisual::query()->where('user_id', $usuario->id)->value('painel') : null;
        $configurados = collect($salvo['blocos'] ?? [])->filter(fn ($bloco): bool => is_array($bloco) && isset(self::BLOCOS[$bloco['chave'] ?? '']));

        $ordenados = $configurados->unique('chave')->values();
        $faltantes = collect(self::BLOCOS)->keys()->diff($ordenados->pluck('chave'))->map(fn (string $chave): array => ['chave' => $chave, 'visivel' => true]);

        return $ordenados->concat($faltantes)
            ->map(fn (array $bloco): array => ['chave' => $bloco['chave'], 'rotulo' => self::BLOCOS[$bloco['chave']], 'visivel' => (bool) ($bloco['visivel'] ?? true)])
            ->values()
            ->all();
    }
}
