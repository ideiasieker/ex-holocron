<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\Prazo;
use App\Models\Tarefa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Sugestões enquanto o usuário digita numa busca de lista. Só mostra o que a pessoa pode ver.
 */
class SugestoesBuscaController extends Controller
{
    public function index(Request $request, string $modulo): JsonResponse
    {
        $termo = trim((string) $request->query('q'));

        if (mb_strlen($termo) < 2) {
            return response()->json(['resultados' => []]);
        }

        $usuario = $request->user();
        $like = '%'.addcslashes($termo, '%_\\').'%';

        $resultados = match ($modulo) {
            'tarefas' => Tarefa::query()->visiveisPara($usuario)->where('descricao', 'like', $like)->latest('id')->limit(10)->get()
                ->map(fn (Tarefa $tarefa): array => ['id' => $tarefa->id, 'nome' => $tarefa->descricao, 'detalhe' => $tarefa->data?->format('d/m/Y')]),
            'agenda' => Evento::query()->visiveisPara($usuario)->where('titulo', 'like', $like)->latest('id')->limit(10)->get()
                ->map(fn (Evento $evento): array => ['id' => $evento->id, 'nome' => $evento->titulo, 'detalhe' => $evento->inicio?->format('d/m/Y H:i')]),
            'prazos-audiencias' => Prazo::query()->visiveisPara($usuario)->where('descricao', 'like', $like)->latest('id')->limit(10)->get()
                ->map(fn (Prazo $prazo): array => ['id' => $prazo->id, 'nome' => $prazo->descricao, 'detalhe' => $prazo->data_fim?->format('d/m/Y')]),
            default => [],
        };

        return response()->json(['resultados' => collect($resultados)->map(fn (array $item): array => [...$item, 'nome' => Str::limit((string) $item['nome'], 80)])->values()]);
    }
}
