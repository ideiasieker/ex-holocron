<?php

namespace App\Support;

use App\Models\PreferenciaVisual;
use App\Models\User;

/**
 * Cores do ambiente. "Atual" são os padrões abaixo; cada usuário pode sobrepor qualquer um deles.
 * As cores de etiquetas não entram aqui (decisão do administrador, 01/11/2026).
 */
final class TemaVisual
{
    /** @var array<string, array{rotulo: string, padrao: string}> */
    public const CORES = [
        'areia' => ['rotulo' => 'Cor da sidebar antiga (areia)', 'padrao' => '#E5E5DF'],
        'areia-clara' => ['rotulo' => 'Fundo de campos e destaques', 'padrao' => '#F2F2EE'],
        'superficie' => ['rotulo' => 'Fundo de cartões e página', 'padrao' => '#FFFFFF'],
        'sidebar' => ['rotulo' => 'Menu lateral', 'padrao' => '#FFFFFF'],
        'borda' => ['rotulo' => 'Bordas e linhas', 'padrao' => '#E8E8E2'],
        'texto' => ['rotulo' => 'Texto', 'padrao' => '#595956'],
        'texto-secundario' => ['rotulo' => 'Texto secundário', 'padrao' => '#818C8B'],
        'texto-suave' => ['rotulo' => 'Texto suave', 'padrao' => '#A5A5A0'],
        'titulo' => ['rotulo' => 'Títulos', 'padrao' => '#000000'],
        'acento' => ['rotulo' => 'Destaque (botões e itens ativos)', 'padrao' => '#A8A254'],
        'acento-texto' => ['rotulo' => 'Destaque em texto (hover)', 'padrao' => '#8A8444'],
        'acento-forte' => ['rotulo' => 'Links e textos de destaque', 'padrao' => '#6F6A32'],
        'acento-suave' => ['rotulo' => 'Destaque suave (fundo)', 'padrao' => '#EFEEE3'],
    ];

    /** Tema de teste: verde-água, para comparar com o atual. */
    public const TESTE = [
        'areia' => '#DCE6E3', 'areia-clara' => '#F2F6F5', 'superficie' => '#FFFFFF', 'sidebar' => '#F2F6F5',
        'borda' => '#D9E3E0', 'texto' => '#3D4A48', 'texto-secundario' => '#6B7A78', 'texto-suave' => '#9AA8A5',
        'titulo' => '#000000', 'acento' => '#7FB8B3', 'acento-texto' => '#3F7A74', 'acento-forte' => '#2E5F5A',
        'acento-suave' => '#E4F1EF',
    ];

    /**
     * Cores que o usuário personalizou (só as válidas, só as conhecidas).
     *
     * @return array<string, string>
     */
    public static function doUsuario(?User $usuario): array
    {
        $cores = $usuario ? PreferenciaVisual::query()->where('user_id', $usuario->id)->value('cores') : null;

        return collect($cores ?? [])
            ->filter(fn ($valor, $chave): bool => array_key_exists($chave, self::CORES) && is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1)
            ->map(fn (string $valor): string => strtoupper($valor))
            ->all();
    }

    /**
     * Bloco de CSS com as cores personalizadas. Vazio quando o usuário está no tema atual.
     */
    public static function css(?User $usuario): string
    {
        $cores = self::doUsuario($usuario);

        if ($cores === []) {
            return '';
        }

        $linhas = collect($cores)->map(fn (string $valor, string $chave): string => "--color-{$chave}: {$valor};")->implode(' ');

        return ':root { '.$linhas.' }';
    }
}
