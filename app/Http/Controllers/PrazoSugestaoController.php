<?php

namespace App\Http\Controllers;

use App\Models\Prazo;
use App\Models\Publicacao;
use App\Services\SugestorPrazo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PrazoSugestaoController extends Controller
{
    public function __construct(private SugestorPrazo $sugestor) {}

    public function rapido(Publicacao $publicacao): JsonResponse
    {
        try {
            $sugestao = $this->sugestor->analisarRapido($publicacao);

            return response()->json($sugestao->toArray());
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Não foi possível sugerir o prazo',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function completo(Publicacao $publicacao): JsonResponse
    {
        try {
            $sugestao = $this->sugestor->analisarCompleto($publicacao);

            return response()->json($sugestao->toArray());
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Não foi possível analisar o prazo',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function criar(Publicacao $publicacao): RedirectResponse
    {
        try {
            $sugestao = $this->sugestor->analisarRapido($publicacao);

            // Criar prazo com dados sugeridos
            $prazo = new Prazo([
                'publicacao_id' => $publicacao->id,
                'processo_id' => $publicacao->processo_id,
                'descricao' => 'Prazo sugerido a partir de publicação',
                'tipo' => 'legal',
                'data_inicio' => $sugestao->data_inicio,
                'dias' => $sugestao->dias,
                'tipo_contagem' => $sugestao->tipo_contagem,
                'data_fim' => $sugestao->data_fim,
                'responsavel_id' => auth()->id(),
            ]);

            $prazo->save();

            return redirect()->route('prazos.show', $prazo)
                ->with('success', 'Prazo criado a partir da sugestão');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Erro ao criar prazo: '.$e->getMessage());
        }
    }
}
