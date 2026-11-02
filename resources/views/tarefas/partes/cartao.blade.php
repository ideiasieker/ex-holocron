{{-- Cartão da tarefa, usado na lista e no kanban. Recebe $tarefa. --}}
@php
    $vinculo = $tarefa->processo ?? $tarefa->caso ?? $tarefa->atendimento;
    $corPrioridade = match ($tarefa->prioridade) {
        \App\Enums\PrioridadeTarefa::Urgente => 'bg-red-100 text-red-800',
        \App\Enums\PrioridadeTarefa::Alta => 'bg-amber-100 text-amber-800',
        default => 'bg-areia-clara',
    };
@endphp

<a href="{{ route('tarefas.show', $tarefa) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
    <div class="mb-1 flex flex-wrap items-center gap-2 text-base">
        <span @class(['font-medium', 'text-red-700' => $tarefa->estaAtrasada(), 'text-texto-secundario' => ! $tarefa->estaAtrasada()])>
            {{ $tarefa->data->format('d/m/Y') }}{{ $tarefa->estaAtrasada() ? ' · atrasada' : '' }}
        </span>
        <span class="rounded-pill px-2 {{ $corPrioridade }}">{{ $tarefa->prioridade->rotulo() }}</span>
        <span class="rounded-pill bg-areia-clara px-2">{{ $tarefa->lista?->nome }}</span>
        @if ($tarefa->comentarios_count)
            <span class="text-texto-secundario">{{ $tarefa->comentarios_count }} {{ $tarefa->comentarios_count === 1 ? 'comentário' : 'comentários' }}</span>
        @endif
    </div>
    <p class="font-medium text-titulo">{{ $tarefa->descricao }} <x-etiquetas-chips :etiquetas="$tarefa->etiquetas" /></p>
    @if ($vinculo)
        <p class="truncate text-base text-texto-secundario">{{ \App\Http\Controllers\TarefaController::nomeDoVinculo($vinculo) }}</p>
    @endif
    <p class="mt-1 truncate text-base text-texto-secundario">{{ $tarefa->responsaveis->pluck('name')->implode(', ') }}</p>
</a>
