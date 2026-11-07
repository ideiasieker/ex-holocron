<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\CofreTotpConta;
use App\Models\LogAuditoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Relatório do Authenticator: quem gerou e quem copiou códigos de cada conta nos últimos 30 dias.
 * Só mostra contagens e o último uso; o código nunca aparece.
 */
class CofreTotpRelatorioController extends Controller
{
    private const DIAS = 30;

    public function index(Request $request): View
    {
        $registros = LogAuditoria::query()
            ->where('entidade', (new CofreTotpConta)->getTable())
            ->whereIn('acao', ['gerar_codigo_totp', 'copiar_codigo_totp'])
            ->where('criado_em', '>=', now()->subDays(self::DIAS))
            ->orderByDesc('criado_em')
            ->limit(20000)
            ->get(['entidade_id', 'usuario_id', 'acao', 'criado_em', 'ip']);

        $contas = CofreTotpConta::query()->whereIn('id', $registros->pluck('entidade_id')->filter()->unique())->get(['id', 'titulo'])->keyBy('id');
        $usuarios = User::query()->whereIn('id', $registros->pluck('usuario_id')->filter()->unique())->get(['id', 'name'])->keyBy('id');

        $linhas = $registros->groupBy(fn (LogAuditoria $registro): string => $registro->entidade_id.'|'.$registro->usuario_id)
            ->map(fn (Collection $grupo): array => [
                'conta' => $contas[$grupo->first()->entidade_id]->titulo ?? 'Conta removida',
                'usuario' => $usuarios[$grupo->first()->usuario_id]->name ?? '—',
                'gerados' => $grupo->where('acao', 'gerar_codigo_totp')->count(),
                'copiados' => $grupo->where('acao', 'copiar_codigo_totp')->count(),
                'ultimo_uso' => $grupo->first()->criado_em,
                'ip' => $grupo->first()->ip,
            ])
            ->sortBy([['conta', 'asc'], ['usuario', 'asc']])
            ->values();

        return view('configuracoes.authenticator-relatorio', ['linhas' => $linhas, 'dias' => self::DIAS]);
    }
}
