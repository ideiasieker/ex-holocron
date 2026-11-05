<?php

namespace App\Http\Controllers;

use App\Models\Equipe;
use App\Models\Etiqueta;
use App\Models\User;
use App\Services\Agenda;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Agenda em lista, dia, semana e mês, com filtros de tipo, pessoa ou equipe
 * e busca (especificação 8.1; núcleo D-11, D-23a, D-33).
 */
class AgendaController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'modo' => ['nullable', 'in:lista,dia,semana,mes,ano,periodo'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
            'data' => ['nullable', 'date'],
            // Período escolhido: até um ano.
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de', 'before_or_equal:'.Carbon::parse($request->input('de') ?: today())->addYear()->toDateString()],
            'periodo_rapido' => ['nullable', 'in:'.implode(',', array_keys(Agenda::PERIODOS_RAPIDOS))],
            'tipos' => ['nullable', 'array'],
            'tipos.*' => ['in:'.implode(',', array_keys(Agenda::TIPOS))],
            'status' => ['nullable', 'array'],
            'status.*' => ['in:'.implode(',', array_keys(Agenda::STATUS))],
            // De quem: várias opções marcadas ("equipe-ID" ou ID de usuário). pessoas_aplicado marca que o filtro foi enviado pelo botão Aplicar.
            'pessoas' => ['nullable', 'array'],
            'pessoas.*' => ['string', 'max:30'],
            'pessoas_aplicado' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
            'etiqueta' => ['nullable', 'integer'],
            'etiquetas' => ['nullable', 'array'],
            'etiquetas.*' => ['integer'],
            'criado_por' => ['nullable', 'integer'],
        ]);

        $usuario = $request->user();
        // Padrão: lista do ano vigente (1º de janeiro a 31 de dezembro).
        $modo = ($filtros['modo'] ?? 'lista') === 'periodo' ? 'lista' : ($filtros['modo'] ?? 'lista');
        $data = Carbon::parse($filtros['data'] ?? today())->startOfDay();
        $tipos = $filtros['tipos'] ?? array_keys(Agenda::TIPOS);
        // Padrão: todos os status marcados. "Todos" (valor vazio) em De quem não volta para o usuário.
        $status = array_key_exists('status', $request->query()) ? ($filtros['status'] ?? []) : array_keys(Agenda::STATUS);

        [$de, $ate, $anterior, $proxima, $titulo] = match ($modo) {
            'dia' => [$data, $data, $data->copy()->subDay(), $data->copy()->addDay(), $data->translatedFormat('l, d \d\e F \d\e Y')],
            'mes' => [
                $data->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY),
                $data->copy()->subMonthNoOverflow(),
                $data->copy()->addMonthNoOverflow(),
                $data->translatedFormat('F \d\e Y'),
            ],
            'ano' => [$data->copy()->startOfYear(), $data->copy()->endOfYear()->startOfDay(), $data->copy()->subYear(), $data->copy()->addYear(), (string) $data->year],
            // Lista: de uma data a outra, escolhidas pelo usuário (padrão: 30 dias a partir de hoje).
            'lista', 'periodo' => (function () use ($filtros): array {
                $rapido = $filtros['periodo_rapido'] ?? null;

                if ($rapido !== null && $rapido !== 'definir') {
                    [$de, $ate, $rotulo] = Agenda::intervaloRapido($rapido);
                    $dias = (int) $de->diffInDays($ate) + 1;

                    return [$de, $ate, $de->copy()->subDays($dias), $de->copy()->addDays($dias), $rotulo.' · '.$de->format('d/m/Y').($de->isSameDay($ate) ? '' : ' a '.$ate->format('d/m/Y'))];
                }

                // Padrão: do 1º dia ao último dia do ano vigente.
                $de = Carbon::parse($filtros['de'] ?? now()->startOfYear())->startOfDay();
                $ate = Carbon::parse($filtros['ate'] ?? now()->endOfYear())->startOfDay();
                $dias = (int) $de->diffInDays($ate) + 1;

                return [$de, $ate, $de->copy()->subDays($dias), $de->copy()->addDays($dias), 'De '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y')];
            })(),
            default => [
                $data->copy()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfWeek(Carbon::SUNDAY),
                $data->copy()->subWeek(),
                $data->copy()->addWeek(),
                'Semana de '.$data->copy()->startOfWeek(Carbon::MONDAY)->format('d/m').' a '.$data->copy()->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
            ],
        };

        [$pessoasMarcadas, $pessoas, $pessoasTodas] = $this->pessoasDoFiltro($request, $filtros, $modo, $usuario);
        $agenda->comEtiqueta(array_map('intval', array_filter(array_merge($filtros['etiquetas'] ?? [], isset($filtros['etiqueta']) ? [$filtros['etiqueta']] : []))));
        $agenda->criadoPor(isset($filtros['criado_por']) ? (int) $filtros['criado_por'] : null);
        $itens = $agenda->itens($usuario, $de, $ate, $tipos, $pessoas, (string) ($filtros['q'] ?? ''), $status);

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $itens->map(fn (array $item): array => [
                $item['inicio']->format('d/m/Y H:i'),
                Agenda::TIPOS[$item['tipo']] ?? $item['tipo'],
                $item['titulo'],
                $item['detalhe'] ?? '',
                $item['situacao'] ?? '',
            ])->values()->all();

            return Exportacao::responder($formato, 'agenda-'.$de->format('Y-m-d').'-a-'.$ate->format('Y-m-d'), 'Agenda', ['Data e hora', 'Tipo', 'Título', 'Detalhe', 'Situação'], $linhas, 'Período: '.$de->format('d/m/Y').' a '.$ate->format('d/m/Y'));
        }

        return view('agenda.index', [
            'modo' => $modo,
            'data' => $data,
            'de' => $de,
            'ate' => $ate,
            'anterior' => $anterior,
            'proxima' => $proxima,
            'titulo' => $titulo,
            'filtros' => $filtros,
            'tipos' => $tipos,
            'status' => $status,
            'itens' => $this->ordenarItens($itens, $request),
            'porDia' => $itens->groupBy(fn (array $item): string => $item['inicio']->format('Y-m-d')),
            'pessoasMarcadas' => $pessoasMarcadas,
            'pessoasTodas' => $pessoasTodas,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'etiquetas' => Etiqueta::ativas(),
            'equipes' => Equipe::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
        ]);
    }

    /**
     * Filtro de atribuição: meus, de uma pessoa ou de uma equipe (especificação 8.1).
     *
     * @return list<int>|null
     */
    /**
     * Ordena a lista pela coluna pedida. Sem pedido, vale a ordem cronológica.
     *
     * @param  Collection<int, array<string, mixed>>  $itens
     * @return Collection<int, array<string, mixed>>
     */
    private function ordenarItens(Collection $itens, Request $request): Collection
    {
        [$campo, $direcao] = OrdenarLista::pedido($request, 'data', 'asc');

        $valor = match ($campo) {
            'data', 'hora' => fn (array $item): int => $item['inicio']->timestamp,
            'tipo' => fn (array $item): string => (string) (Agenda::TIPOS[$item['tipo']] ?? $item['tipo']),
            'titulo' => fn (array $item): string => mb_strtolower((string) $item['titulo']),
            'detalhe' => fn (array $item): string => mb_strtolower((string) ($item['detalhe'] ?? '')),
            'situacao' => fn (array $item): string => mb_strtolower((string) ($item['situacao'] ?? '')),
            default => fn (array $item): int => $item['inicio']->timestamp,
        };

        $ordenados = $itens->sortBy($valor)->values();

        return $direcao === 'desc' ? $ordenados->reverse()->values() : $ordenados;
    }

    /**
     * De quem: as opções marcadas (equipes como "equipe-ID", usuários pelo ID), se todas estão marcadas e
     * os IDs de usuários que elas cobrem (null = sem filtro). Sem envio pelo botão Aplicar, a lista começa com o próprio usuário.
     *
     * @return array{0: list<string>, 1: ?list<int>, 2: bool}
     */
    private function pessoasDoFiltro(Request $request, array $filtros, string $modo, User $usuario): array
    {
        $equipes = Equipe::query()->where('ativo', true)->orderBy('nome')->get(['id']);
        $usuarios = User::query()->where('ativo', true)->orderBy('name')->get(['id']);
        $todas = [
            ...$equipes->map(fn (Equipe $equipe): string => 'equipe-'.$equipe->id)->all(),
            ...$usuarios->map(fn (User $pessoa): string => (string) $pessoa->id)->all(),
        ];

        $marcadas = $request->boolean('pessoas_aplicado')
            ? array_values(array_map('strval', $filtros['pessoas'] ?? []))
            : ($modo === 'lista' ? [(string) $usuario->id] : $todas);

        if (count(array_intersect($todas, $marcadas)) === count($todas)) {
            return [$marcadas, null, true];
        }

        $ids = [];

        foreach ($marcadas as $valor) {
            if (str_starts_with($valor, 'equipe-')) {
                $ids = [...$ids, ...DB::table('equipe_usuario')->where('equipe_id', (int) substr($valor, 7))->pluck('usuario_id')->map(fn ($id): int => (int) $id)->all()];
            } elseif (ctype_digit($valor)) {
                $ids[] = (int) $valor;
            }
        }

        return [$marcadas, array_values(array_unique($ids)), false];
    }
}
