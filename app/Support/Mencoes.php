<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Menções em comentários: "@Nome do Usuário" (como no Astrea). O texto fica
 * como foi escrito; os ids mencionados são gravados à parte, para avisar e
 * destacar.
 */
class Mencoes
{
    /**
     * Usuários ativos citados no texto com "@" seguido do nome completo, ou do
     * começo do nome quando só um usuário tem esse começo.
     *
     * @return list<int>
     */
    public static function extrair(string $texto): array
    {
        if (! str_contains($texto, '@')) {
            return [];
        }

        $normalizado = ' '.NormalizadorBusca::normalizar(str_replace('@', ' @', $texto)).' ';
        $ids = [];

        // Nomes mais longos primeiro, para "@Ana Souza" não virar "@Ana".
        $usuarios = self::usuarios()->sortByDesc(fn (User $usuario): int => mb_strlen((string) $usuario->name_busca));

        foreach ($usuarios as $usuario) {
            $nome = (string) $usuario->name_busca;

            if ($nome !== '' && preg_match('/@'.preg_quote($nome, '/').'(?![\p{L}\p{N}])/u', $normalizado)) {
                $ids[] = $usuario->id;
                $normalizado = preg_replace('/@'.preg_quote($nome, '/').'(?![\p{L}\p{N}])/u', ' ', $normalizado);
            }
        }

        // Só o primeiro nome (ex.: "@Pablo"), se for de um usuário só.
        preg_match_all('/@([\p{L}\p{N}.]+)/u', $normalizado, $restantes);

        foreach ($restantes[1] as $parte) {
            $candidatos = $usuarios->filter(fn (User $usuario): bool => str_starts_with((string) $usuario->name_busca.' ', $parte.' '));

            if ($candidatos->count() === 1) {
                $ids[] = $candidatos->first()->id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Texto escapado, com as menções dos usuários citados destacadas.
     *
     * @param  list<int>|null  $ids
     */
    public static function destacar(string $texto, ?array $ids): HtmlString
    {
        $html = e($texto);

        if ($ids) {
            $nomes = self::usuarios()->whereIn('id', $ids)->pluck('name')
                ->flatMap(fn (string $nome): array => [$nome, strtok($nome, ' ')])
                ->sortByDesc(fn (string $nome): int => mb_strlen($nome));

            foreach ($nomes as $nome) {
                $html = preg_replace(
                    '/(?<![\p{L}\p{N}>])@'.preg_quote(e($nome), '/').'(?![\p{L}\p{N}])/iu',
                    '<span class="rounded-pill bg-acento-suave px-1 font-medium text-acento-forte">$0</span>',
                    $html,
                );
            }
        }

        return new HtmlString($html);
    }

    /**
     * @return Collection<int, User>
     */
    public static function usuarios(): Collection
    {
        return once(fn () => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name', 'name_busca']));
    }
}
