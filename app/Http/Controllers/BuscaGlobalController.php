<?php

namespace App\Http\Controllers;

use App\Services\BuscaGlobal;
use App\Services\BuscaPorCliente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Busca global: sugestões da topbar (JSON, a partir do 2º caractere) e a
 * tela de resultados, com abas e tabela (tarefas D2).
 */
class BuscaGlobalController extends Controller
{
    /**
     * Sugestões da topbar, enquanto o usuário digita.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $termo = trim((string) $request->query('q', ''));

        if (mb_strlen($termo) < 2) {
            return response()->json(['termo' => $termo, 'itens' => []]);
        }

        $itens = (new BuscaGlobal($request->user()))
            ->buscar($termo, BuscaGlobal::LIMITE_SUGESTOES)
            ->map(fn (array $linha): array => [
                'tipo' => $linha['tipo'],
                'titulo' => $linha['titulo'],
                'cliente' => $linha['cliente'],
                'url' => $linha['url'],
            ])
            ->values();

        return response()->json(['termo' => $termo, 'itens' => $itens]);
    }

    /**
     * Tela de resultados: o termo, as abas com contagem e a tabela paginada.
     */
    public function resultados(Request $request): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'aba' => ['nullable', 'in:'.implode(',', array_keys(BuscaGlobal::ABAS))],
            'por_pagina' => ['nullable', 'in:'.implode(',', BuscaGlobal::OPCOES_POR_PAGINA)],
        ]);

        $termo = trim((string) ($filtros['q'] ?? ''));
        $abaAtual = $filtros['aba'] ?? 'todos';
        $porPagina = (int) ($filtros['por_pagina'] ?? 0);

        $linhas = (new BuscaGlobal($request->user()))->buscar($termo);
        $daAba = BuscaGlobal::daAba($linhas, $abaAtual);

        // Agrupa por cliente: resultados do mesmo cliente ficam juntos, antes da paginação.
        $daAba = $daAba->sortBy(fn (array $linha): string => mb_strtolower((string) ($linha['cliente'] ?: 'zzz sem cliente')))->values();

        // "Todos" (0) mostra tudo em uma página; os demais valores paginam.
        $tamanho = $porPagina > 0 ? $porPagina : max($daAba->count(), 1);
        $pagina = LengthAwarePaginator::resolveCurrentPage();

        $paginador = new LengthAwarePaginator(
            $daAba->forPage($pagina, $tamanho)->values(),
            $daAba->count(),
            $tamanho,
            $pagina,
            ['path' => $request->url()],
        );

        if ($abaAtual === 'clientes') {
            return view('busca.resultados', [
                'termo' => $termo,
                'abaAtual' => $abaAtual,
                'abas' => BuscaGlobal::ABAS,
                'contagens' => BuscaGlobal::contagens(collect()),
                'porPagina' => 0,
                'opcoesPorPagina' => BuscaGlobal::OPCOES_POR_PAGINA,
                'grupos' => app(BuscaPorCliente::class, ['usuario' => $request->user()])->porCliente($termo),
                'linhas' => new LengthAwarePaginator([], 0, 1),
            ]);
        }

        return view('busca.resultados', [
            'termo' => $termo,
            'abaAtual' => $abaAtual,
            'abas' => BuscaGlobal::ABAS,
            'contagens' => BuscaGlobal::contagens($linhas),
            'porPagina' => $porPagina,
            'opcoesPorPagina' => BuscaGlobal::OPCOES_POR_PAGINA,
            'linhas' => $paginador->withQueryString(),
        ]);
    }
}
