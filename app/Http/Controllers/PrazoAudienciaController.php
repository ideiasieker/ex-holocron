<?php

namespace App\Http\Controllers;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoSolicitacao;
use App\Models\Audiencia;
use App\Models\EstadoPrazo;
use App\Models\Etiqueta;
use App\Models\Prazo;
use App\Models\SolicitacaoRemarcacao;
use App\Models\User;
use App\Support\CpfCnpj;
use App\Support\Exportacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Prazos e Audiências: página única com prazos, audiências e pedidos de
 * remarcação (núcleo D-84 a D-87a; D08). O que é de processo restrito
 * aparece só para quem vê o processo ou é responsável (D-66).
 */
class PrazoAudienciaController extends Controller
{
    public function __invoke(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'aba' => ['nullable', 'in:prazos,audiencias,remarcacoes'],
            'q' => ['nullable', 'string', 'max:100'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date'],
            'responsavel' => ['nullable', 'array'],
            'responsavel.*' => ['integer'],
            'estado' => ['nullable', 'string', 'max:20'],
            'situacao' => ['nullable', 'in:'.collect(SituacaoAudiencia::cases())->pluck('value')->implode(',').',todas'],
            'etiqueta' => ['nullable', 'integer'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $usuario = $request->user();
        $aba = $filtros['aba'] ?? 'prazos';
        $termo = trim((string) ($filtros['q'] ?? ''));
        $aberto = EstadoPrazo::doSistema(SituacaoPrazo::Aberto);

        $porProcesso = function (Builder $consulta) use ($termo): void {
            $digitos = CpfCnpj::digitos($termo);

            $consulta->where(function (Builder $busca) use ($termo, $digitos): void {
                $busca->whereHas('processo.contatos', fn (Builder $contatos) => $contatos->pesquisar($termo));

                if (strlen($digitos) >= 4) {
                    $busca->orWhereHas('processo', fn (Builder $processo) => $processo->where('numero_cnj', 'like', "%{$digitos}%"));
                }
            });
        };

        $prazos = Prazo::query()
            ->visiveisPara($usuario)
            ->with(['processo', 'responsavel', 'estado'])
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(fn (Builder $busca) => $busca
                ->where('descricao', 'like', '%'.$termo.'%')
                ->orWhere(fn (Builder $doProcesso) => $porProcesso($doProcesso))))
            ->when($filtros['de'] ?? null, fn (Builder $consulta, string $de) => $consulta->whereDate('data_fim', '>=', $de))
            ->when($filtros['ate'] ?? null, fn (Builder $consulta, string $ate) => $consulta->whereDate('data_fim', '<=', $ate))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $consulta) => $consulta->where(fn (Builder $quem) => $quem->whereIn('responsavel_id', $filtros['responsavel'])->orWhereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $filtros['responsavel']))))
            // Abre nos prazos abertos; "todos" mostra qualquer estado.
            ->when(($filtros['estado'] ?? 'abertos') === 'abertos', fn (Builder $consulta) => $consulta->where('estado_id', $aberto->id))
            ->when(is_numeric($filtros['estado'] ?? null), fn (Builder $consulta) => $consulta->where('estado_id', (int) $filtros['estado']))
            ->orderBy('data_fim');

        $audiencias = Audiencia::query()
            ->visiveisPara($usuario)
            ->with(['processo', 'responsaveis', 'etiquetas'])
            ->when($filtros['etiqueta'] ?? null, fn (Builder $consulta, $etiqueta) => $consulta->comEtiqueta((int) $etiqueta))
            ->when(! empty($filtros['etiquetas'] ?? null), fn (Builder $consulta) => $consulta->comQualquerEtiqueta(array_map('intval', $filtros['etiquetas'])))
            ->when(mb_strlen($termo) >= 2, fn (Builder $consulta) => $consulta->where(fn (Builder $busca) => $busca
                ->where('local', 'like', '%'.$termo.'%')
                ->orWhere(fn (Builder $doProcesso) => $porProcesso($doProcesso))
            ))
            ->when($filtros['de'] ?? null, fn (Builder $consulta, string $de) => $consulta->whereDate('data_hora', '>=', $de))
            ->when($filtros['ate'] ?? null, fn (Builder $consulta, string $ate) => $consulta->whereDate('data_hora', '<=', $ate))
            ->when(filled($filtros['responsavel'] ?? null), fn (Builder $consulta) => $consulta->whereHas('responsaveis', fn (Builder $r) => $r->whereIn('users.id', $filtros['responsavel'])))
            ->when(($filtros['situacao'] ?? 'designada') !== 'todas', fn (Builder $consulta) => $consulta->where('situacao', $filtros['situacao'] ?? 'designada'))
            ->orderBy('data_hora');

        $remarcacoes = SolicitacaoRemarcacao::query()
            ->with(['referencia', 'solicitante'])
            ->where('situacao', SituacaoSolicitacao::Pendente)
            ->oldest('id')
            ->get()
            ->filter(fn (SolicitacaoRemarcacao $solicitacao): bool => $solicitacao->referencia !== null && $solicitacao->referencia->visivelPara($usuario))
            ->values();

        $hoje = today();

        if (($formato = Exportacao::formato($request)) !== null && $aba !== 'remarcacoes') {
            if ($aba === 'audiencias') {
                $linhas = $audiencias->get()->map(fn (Audiencia $audiencia): array => [
                    $audiencia->data_hora?->format('d/m/Y H:i'),
                    $audiencia->tipo?->rotulo(),
                    $audiencia->processo?->numeroCnjFormatado() ?? $audiencia->processo?->objeto,
                    $audiencia->local,
                    $audiencia->responsaveis->pluck('name')->implode(', '),
                    $audiencia->situacao->rotulo(),
                ])->all();

                return Exportacao::responder($formato, 'audiencias-'.now()->format('Y-m-d-His'), 'Audiências', ['Data e hora', 'Tipo', 'Processo', 'Local', 'Responsáveis', 'Situação'], $linhas);
            }

            $linhas = $prazos->get()->map(fn (Prazo $prazo): array => [
                $prazo->data_fim?->format('d/m/Y'),
                $prazo->descricao,
                $prazo->processo?->numeroCnjFormatado(),
                $prazo->responsavel?->name,
                $prazo->estado?->nome,
            ])->all();

            return Exportacao::responder($formato, 'prazos-'.now()->format('Y-m-d-His'), 'Prazos', ['Vencimento', 'Descrição', 'Processo', 'Responsável', 'Estado'], $linhas);
        }

        return view('prazos-audiencias.index', [
            'aba' => $aba,
            'filtros' => $filtros,
            'prazos' => $aba === 'prazos' ? $prazos->paginate(25)->withQueryString() : null,
            'audiencias' => $aba === 'audiencias' ? $audiencias->paginate(25)->withQueryString() : null,
            'etiquetas' => Etiqueta::ativas(MostrarEtiquetaEm::Audiencia),
            'remarcacoes' => $remarcacoes,
            'indicadores' => [
                'Prazos que vencem hoje' => Prazo::query()->visiveisPara($usuario)->where('estado_id', $aberto->id)->whereDate('data_fim', $hoje)->count(),
                'Prazos nos próximos 7 dias' => Prazo::query()->visiveisPara($usuario)->where('estado_id', $aberto->id)->whereDate('data_fim', '>', $hoje)->whereDate('data_fim', '<=', $hoje->copy()->addDays(7))->count(),
                'Prazos atrasados' => Prazo::query()->visiveisPara($usuario)->where('estado_id', $aberto->id)->whereDate('data_fim', '<', $hoje)->count(),
                'Audiências nos próximos 7 dias' => Audiencia::query()->visiveisPara($usuario)->where('situacao', SituacaoAudiencia::Designada)->whereBetween('data_hora', [$hoje->copy()->startOfDay(), $hoje->copy()->addDays(7)->endOfDay()])->count(),
            ],
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'estados' => EstadoPrazo::query()->where('ativo', true)->orderBy('id')->get(),
            'situacoesAudiencia' => SituacaoAudiencia::cases(),
        ]);
    }
}
