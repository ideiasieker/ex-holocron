@php
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $nomesQualificacao = $qualificacoes->pluck('nome', 'id');
    $podeEditar = auth()->user()->can('processos.editar');
    $titulo = $processo->numeroCnjFormatado() ?? 'Processo extrajudicial';

    $abas = [
        'informacoes' => 'Resumo',
        'atividades' => 'Atividades ('.($processo->tarefas->where('situacao', \App\Enums\SituacaoTarefa::Pendente)->count() + $processo->prazos->count() + $processo->audiencias->count()).')',
        'documentos' => 'Documentos',
        'andamentos' => 'Histórico ('.$linhaDoTempo->count().')',
    ];

    $abaComErro = match (true) {
        $errors->andamento->any() => 'andamentos',
        default => null,
    };
    $abaInicial = $abaComErro ?? (array_key_exists((string) request('aba'), $abas) ? request('aba') : 'informacoes');
@endphp

<x-layouts.app :titulo="$titulo">
@php
                $origem = $processo->vinculoDeOrigem;
                $vinculadosVisiveis = $processo->vinculados->filter(fn ($vinculo) => $vinculo->processo && $vinculo->processo->visivelPara(auth()->user()));
                $nomeProcesso = fn ($item) => $item->numeroCnjFormatado() ?? 'Extrajudicial · '.\Illuminate\Support\Str::limit((string) $item->objeto, 50);
@endphp
    @include('processos.partes.cabecalho')

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Conflito de interesse: alerta para análise, não bloqueia (D-17, D-17a). --}}
    @foreach ($alertas as $alerta)
        <div class="mb-4 rounded-card bg-amber-100 p-4 text-base text-amber-900" role="alert">
            <p class="font-semibold">Possível conflito de interesse: {{ $alerta['contato']->nome }}</p>
            <p>Este contato aparece como cliente e como parte contrária em registros do escritório visíveis para você.</p>
        </div>
    @endforeach

    <div x-data="{ aba: @js($abaInicial) }">
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Abas da ficha">
            @foreach ($abas as $chave => $tituloAba)
                <button
                    type="button"
                    @click="aba = '{{ $chave }}'"
                    :class="aba === '{{ $chave }}' ? 'bg-acento font-medium text-titulo' : 'bg-superficie text-texto hover:bg-acento-suave'"
                    class="rounded-pill px-4 py-2 text-base"
                >{{ $tituloAba }}</button>
            @endforeach
        </nav>

        {{-- Informações --}}
        @include('processos.partes.resumo')

        <div x-show="aba === 'atividades'" x-cloak class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold text-titulo">Prazos</h2>
                    @can('prazos_audiencias.criar')
                        <a data-lightbox href="{{ route('prazos.create', ['processo' => $processo->codigo_publico]) }}" class="text-base text-acento-forte hover:underline">+ Novo prazo</a>
                    @endcan
                </div>
                <ul class="space-y-2 text-base">
                    @forelse ($processo->prazos->sortBy('data_fim') as $prazo)
                        <li>
                            <a href="{{ route('prazos.show', $prazo) }}" class="font-medium text-acento-forte hover:underline">{{ $prazo->data_fim?->format('d/m/Y') }} · {{ $prazo->descricao }}</a>
                            <span class="text-texto-secundario">· {{ $prazo->estado?->nome }} · {{ $prazo->responsavel?->name }}</span>
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhum prazo.</li>
                    @endforelse
                </ul>
            </section>
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold text-titulo">Audiências</h2>
                    @can('prazos_audiencias.criar')
                        <a data-lightbox href="{{ route('audiencias.create', ['processo' => $processo->codigo_publico]) }}" class="text-base text-acento-forte hover:underline">+ Nova audiência</a>
                    @endcan
                </div>
                <ul class="space-y-2 text-base">
                    @forelse ($processo->audiencias->sortBy('data_hora') as $audiencia)
                        <li>
                            <a href="{{ route('audiencias.show', $audiencia) }}" class="font-medium text-acento-forte hover:underline">{{ $audiencia->data_hora?->format('d/m/Y H:i') }} · {{ $audiencia->tipo?->rotulo() }}</a>
                            <span class="text-texto-secundario">· {{ $audiencia->situacao?->rotulo() }}</span>
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhuma audiência.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Tarefas --}}
        <div x-show="aba === 'atividades'" x-cloak class="space-y-2">
            @can('tarefas.criar')
                <div class="flex justify-end"><a data-lightbox href="{{ route('tarefas.create', ['processo' => $processo->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Nova tarefa</a></div>
            @endcan
            @forelse ($processo->tarefas as $tarefa)
                <a data-lightbox href="{{ route('tarefas.show', $tarefa) }}" class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $tarefa->descricao }}</p>
                        <p class="text-base text-texto-secundario">{{ $tarefa->responsaveis->pluck('name')->implode(', ') }}</p>
                    </div>
                    <span class="text-base">{{ $tarefa->data->format('d/m/Y') }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $tarefa->situacao->rotulo() }}</span>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma tarefa ligada a este processo.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
