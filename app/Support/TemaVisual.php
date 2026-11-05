<?php

namespace App\Support;

use App\Models\EscritorioDados;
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
        'pagina' => ['rotulo' => 'Fundo da página', 'padrao' => '#FFFFFF'],
        'superficie' => ['rotulo' => 'Fundo de cartões e blocos', 'padrao' => '#FFFFFF'],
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

    /**
     * Temas prontos. Cada um guarda o conjunto completo de cores. "atual" volta aos padrões.
     * Todos têm sidebar clara: o menu usa textos escuros.
     *
     * @var array<string, array{rotulo: string, descricao: string, cores: array<string, string>}>
     */
    public const TEMAS = [
        'atual' => [
            'rotulo' => 'Atual (areia e oliva)',
            'descricao' => 'O padrão do Holocron, definido na decisão D36.',
            'cores' => [],
        ],
        'verde-agua' => [
            'rotulo' => 'Verde-água',
            'descricao' => 'Tons frescos de verde-água, com links em verde escuro.',
            'cores' => [
                'areia' => '#DCE6E3', 'areia-clara' => '#F2F6F5', 'superficie' => '#FFFFFF', 'sidebar' => '#F2F6F5',
                'borda' => '#D9E3E0', 'texto' => '#3D4A48', 'texto-secundario' => '#6B7A78', 'texto-suave' => '#7C8B88',
                'titulo' => '#000000', 'acento' => '#7FB8B3', 'acento-texto' => '#3F7A74', 'acento-forte' => '#2E5F5A',
                'acento-suave' => '#E4F1EF',
            ],
        ],
        'azul-ouro' => [
            'rotulo' => 'Azul e ouro',
            'descricao' => 'Fundo gelado, destaque dourado e links em azul.',
            'cores' => [
                'areia' => '#DCE4EF', 'areia-clara' => '#F1F5FA', 'superficie' => '#FFFFFF', 'sidebar' => '#F4F7FB',
                'borda' => '#D8E0EC', 'texto' => '#1F2A44', 'texto-secundario' => '#5B6785', 'texto-suave' => '#6F7A92',
                'titulo' => '#0B1426', 'acento' => '#E0B144', 'acento-texto' => '#9A6F12', 'acento-forte' => '#2E5C8A',
                'acento-suave' => '#FBF3DC',
            ],
        ],
        'terracota' => [
            'rotulo' => 'Terracota e grafite',
            'descricao' => 'Tons quentes de creme e terracota, com contraste forte.',
            'cores' => [
                'areia' => '#EDE4DA', 'areia-clara' => '#F8F3EE', 'superficie' => '#FFFFFF', 'sidebar' => '#FBF7F2',
                'borda' => '#E8DED3', 'texto' => '#3D3F45', 'texto-secundario' => '#6E6A63', 'texto-suave' => '#7A766F',
                'titulo' => '#22242A', 'acento' => '#E07A5F', 'acento-texto' => '#B5523B', 'acento-forte' => '#A4432D',
                'acento-suave' => '#FBE9E3',
            ],
        ],
        'floresta' => [
            'rotulo' => 'Verde-floresta e ouro',
            'descricao' => 'Verde profundo nos textos, com destaque em ouro.',
            'cores' => [
                'areia' => '#DDE7E1', 'areia-clara' => '#F1F6F3', 'superficie' => '#FFFFFF', 'sidebar' => '#F6F8F5',
                'borda' => '#D7E2DC', 'texto' => '#1F3A32', 'texto-secundario' => '#557167', 'texto-suave' => '#5F7A70',
                'titulo' => '#13251F', 'acento' => '#C9A227', 'acento-texto' => '#8F7414', 'acento-forte' => '#2F5D4E',
                'acento-suave' => '#F7F0D6',
            ],
        ],
        'dashboard' => [
            'rotulo' => 'Dashboard',
            'descricao' => 'Só branco, preto e cinza. Os itens da agenda mantêm as próprias cores.',
            'cores' => [
                'pagina' => '#F3F4F6', 'areia' => '#FFFFFF', 'areia-clara' => '#FFFFFF', 'superficie' => '#FFFFFF', 'sidebar' => '#FFFFFF',
                'borda' => '#E5E5E5', 'texto' => '#000000', 'texto-secundario' => '#000000', 'texto-suave' => '#000000',
                'titulo' => '#000000',
                // Destaques em cinza (botões, item ativo, links e foco). Nada de oliva nem verde.
                'acento' => '#D9D9D9', 'acento-texto' => '#BFBFBF', 'acento-forte' => '#000000', 'acento-suave' => '#FFFFFF',
            ],
        ],
    ];

    /**
     * Chave do tema que corresponde às cores do usuário, ou "personalizado" quando não bate com nenhum.
     */
    public static function temaDoUsuario(?User $usuario): string
    {
        $cores = self::doUsuario($usuario);

        if ($cores === []) {
            return 'atual';
        }

        foreach (self::TEMAS as $chave => $tema) {
            if ($tema['cores'] !== [] && self::mesmasCores($tema['cores'], $cores)) {
                return $chave;
            }
        }

        return 'personalizado';
    }

    /**
     * Cores a guardar para um tema: só as que diferem do padrão, como nas cores personalizadas.
     *
     * @return array<string, string>|null
     */
    public static function coresDoTema(string $chave): ?array
    {
        $cores = collect(self::TEMAS[$chave]['cores'] ?? [])
            ->map(fn (string $valor): string => strtoupper($valor))
            ->filter(fn (string $valor, string $cor): bool => $valor !== strtoupper(self::CORES[$cor]['padrao']))
            ->all();

        return $cores ?: null;
    }

    /**
     * @param  array<string, string>  $esperadas
     * @param  array<string, string>  $atuais
     */
    private static function mesmasCores(array $esperadas, array $atuais): bool
    {
        $efetivas = fn (array $sobre): array => collect(self::CORES)
            ->mapWithKeys(fn (array $cor, string $chave): array => [$chave => strtoupper($sobre[$chave] ?? $cor['padrao'])])
            ->all();

        return $efetivas($esperadas) === $efetivas($atuais);
    }

    /**
     * Cores que o usuário personalizou (só as válidas, só as conhecidas).
     *
     * @return array<string, string>
     */
    public static function doUsuario(?User $usuario): array
    {
        $pessoais = self::pessoais($usuario);

        // Sem cores próprias, vale o tema padrão do escritório.
        return $pessoais !== [] ? $pessoais : self::doEscritorio();
    }

    /**
     * Cores escolhidas pelo próprio usuário (sem o padrão do escritório).
     *
     * @return array<string, string>
     */
    public static function pessoais(?User $usuario): array
    {
        $cores = $usuario ? PreferenciaVisual::query()->where('user_id', $usuario->id)->value('cores') : null;

        return collect($cores ?? [])
            ->filter(fn ($valor, $chave): bool => array_key_exists($chave, self::CORES) && is_string($valor) && preg_match('/^#[0-9A-Fa-f]{6}$/', $valor) === 1)
            ->map(fn (string $valor): string => strtoupper($valor))
            ->all();
    }

    /**
     * Cores do tema padrão do escritório (vazio quando não há tema padrão).
     *
     * @return array<string, string>
     */
    public static function doEscritorio(): array
    {
        $tema = EscritorioDados::atual()->tema_padrao;

        return $tema !== null && array_key_exists($tema, self::TEMAS) ? (self::coresDoTema($tema) ?? []) : [];
    }

    /**
     * Chave do tema padrão do escritório, ou null quando é o padrão do sistema.
     */
    public static function temaPadraoDoEscritorio(): ?string
    {
        $tema = EscritorioDados::atual()->tema_padrao;

        return $tema !== null && array_key_exists($tema, self::TEMAS) && $tema !== 'atual' ? $tema : null;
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

    /**
     * Temas que o escritório oferece aos usuários. Sem escolha salva, todos são oferecidos.
     *
     * @return list<string>
     */
    public static function temasOferecidos(): array
    {
        $escolhidos = EscritorioDados::atual()->temas_oferecidos;

        if ($escolhidos === null) {
            return array_keys(self::TEMAS);
        }

        return array_values(array_filter($escolhidos, fn ($tema): bool => is_string($tema) && array_key_exists($tema, self::TEMAS)));
    }

    /**
     * Salva quais temas são oferecidos. O tema padrão atual, se deixar de ser oferecido, volta ao sistema.
     *
     * @param  list<string>  $temas
     */
    public static function salvarTemasOferecidos(array $temas): void
    {
        $escritorio = EscritorioDados::atual();
        $escritorio->temas_oferecidos = array_values(array_intersect(array_keys(self::TEMAS), $temas));

        if ($escritorio->tema_padrao !== null && ! in_array($escritorio->tema_padrao, $escritorio->temas_oferecidos, true)) {
            $escritorio->tema_padrao = null;
        }

        $escritorio->save();
    }
}
