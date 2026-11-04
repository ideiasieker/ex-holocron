{{-- Coluna 3 da tarefa na Início: check para feito e ícone de concluído (só advogado principal e administrador). --}}
{{-- Recebe: $tarefa, $voltar (endereço de retorno). --}}
@php
    $usuarioAtual = auth()->user();
    $podeMarcarFeita = $tarefa->situacao === \App\Enums\SituacaoTarefa::Pendente
        && ($tarefa->responsaveis->contains('id', $usuarioAtual->id) || $usuarioAtual->perfil === \App\Enums\Perfil::Administrador);
    $podeConcluir = $tarefa->situacao === \App\Enums\SituacaoTarefa::Feita && $usuarioAtual->can('conferir-tarefas');
    $conferente = $usuarioAtual->can('conferir-tarefas');
    // Desmarcar feita: os mesmos envolvidos que o serviço de tarefas aceita (responsável, criador ou conferente).
    $podeDesmarcarFeita = $tarefa->situacao === \App\Enums\SituacaoTarefa::Feita
        && ($tarefa->responsaveis->contains('id', $usuarioAtual->id) || $tarefa->criado_por === $usuarioAtual->id || $conferente);
@endphp

<div class="flex items-center gap-2 self-center text-texto-secundario">
    {{-- Feito: quem é responsável pela tarefa (ou administrador) marca como feita. --}}
    @if ($podeMarcarFeita)
        <form method="POST" action="{{ route('tarefas.feita', $tarefa) }}">
            @csrf
            <input type="hidden" name="voltar" value="{{ $voltar }}">
            <button type="submit" title="Marcar como feita" aria-label="Marcar como feita" class="rounded-pill p-1 hover:text-acento-forte">
                <x-icone nome="aprovar" />
            </button>
        </form>
    @elseif ($podeDesmarcarFeita)
        {{-- Clicar de novo desfaz a marcação: a tarefa volta a pendente. --}}
        <form method="POST" action="{{ route('tarefas.pendente', $tarefa) }}">
            @csrf
            <input type="hidden" name="voltar" value="{{ $voltar }}">
            <button type="submit" title="Desmarcar como feita" aria-label="Desmarcar como feita" class="rounded-pill p-1 text-acento-forte hover:text-texto-secundario">
                <x-icone nome="aprovar" />
            </button>
        </form>
    @else
        <span class="p-1 {{ $tarefa->situacao === \App\Enums\SituacaoTarefa::Pendente ? 'text-texto-suave' : 'text-acento-forte' }}" title="{{ $tarefa->situacao->rotulo() }}">
            <x-icone nome="aprovar" />
        </span>
    @endif

    {{-- Concluído: só advogado principal e administrador veem. --}}
    @if ($conferente)
        @if ($podeConcluir)
            <form method="POST" action="{{ route('tarefas.concluir', $tarefa) }}">
                @csrf
                <button type="submit" title="Confirmar tarefa concluída" aria-label="Confirmar tarefa concluída" class="size-6 rounded-md ring-1 ring-acento hover:bg-acento-suave"></button>
            </form>
        @elseif ($tarefa->situacao === \App\Enums\SituacaoTarefa::Concluida)
            <span class="flex size-6 items-center justify-center rounded-md bg-acento text-titulo" title="Concluída">
                <x-icone nome="aprovar" pequeno />
            </span>
        @endif
    @endif
</div>
