{{-- Ícones de ação da tarefa (coluna 3 da Início). Cada ícone abre um painel; as trocas recarregam a página. --}}
{{-- Recebe: $tarefa, $usuarios, $etiquetasTarefa (cadastradas para tarefa), $voltar (endereço de retorno). --}}
@php
    $usuarioAtual = auth()->user();
    $podeEditar = ! $tarefa->encerrada() && $usuarioAtual->can('tarefas.editar');
    $responsaveisDaTarefa = $tarefa->responsaveis->pluck('id')->all();
    $etiquetasDaTarefa = $tarefa->etiquetas->pluck('id')->all();
    $painel = 'absolute right-0 z-20 mt-2 w-72 space-y-3 rounded-card bg-superficie p-4 text-base shadow-suave ring-1 ring-borda';
    $icone = 'list-none cursor-pointer rounded-pill p-1 hover:text-acento-forte';
@endphp

<div class="flex items-center gap-1 self-center text-texto-secundario opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
    {{-- Responsável: troca quem responde pela tarefa. --}}
    @if ($podeEditar)
        <details class="relative">
            <summary class="{{ $icone }}" title="Responsáveis" aria-label="Trocar responsável"><x-icone nome="pessoa" pequeno /></summary>
            <form method="POST" action="{{ route('tarefas.responsaveis', $tarefa) }}" class="{{ $painel }}">
                @csrf
                <input type="hidden" name="voltar" value="{{ $voltar }}">
                <p class="font-medium text-titulo">Responsáveis</p>
                <div class="max-h-60 space-y-1 overflow-y-auto">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-2 rounded-pill px-2 py-1 hover:bg-areia-clara">
                            <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $responsaveisDaTarefa, true)) class="accent-acento-forte">
                            {{ $usuario->name }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="w-full rounded-pill bg-acento px-4 py-2 text-titulo hover:bg-acento-texto">Salvar responsáveis</button>
            </form>
        </details>
    @endif

    {{-- Etiquetas: marcar ou desmarcar as cadastradas; cada clique salva. --}}
    @if ($podeEditar)
        <details class="relative">
            <summary class="{{ $icone }}" title="Etiquetas" aria-label="Etiquetas da tarefa"><x-icone nome="etiqueta" pequeno /></summary>
            <form method="POST" action="{{ route('tarefas.etiquetas', $tarefa) }}" class="{{ $painel }}">
                @csrf
                <input type="hidden" name="voltar" value="{{ $voltar }}">
                <p class="font-medium text-titulo">Etiquetas</p>
                <div class="max-h-60 space-y-1 overflow-y-auto">
                    @forelse ($etiquetasTarefa as $etiqueta)
                        <label class="flex items-center gap-2 rounded-pill px-2 py-1 hover:bg-areia-clara">
                            <input type="checkbox" name="etiquetas[]" value="{{ $etiqueta->id }}" @checked(in_array($etiqueta->id, $etiquetasDaTarefa, true)) @change="$el.form.submit()" class="accent-acento-forte">
                            <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}" aria-hidden="true"></span>
                            {{ $etiqueta->nome }}
                        </label>
                    @empty
                        <p class="px-2 py-1 text-texto-secundario">Nenhuma etiqueta cadastrada para tarefas.</p>
                    @endforelse
                </div>
                @can('configuracoes.editar')
                    <a href="{{ route('configuracoes.listas.index', 'etiquetas') }}" class="inline-flex items-center gap-2 text-acento-forte hover:underline"><x-icone nome="engrenagem" pequeno /> Gerenciar etiquetas</a>
                @endcan
            </form>
        </details>
    @endif

    {{-- Calendário: reagendar a data devida. Cada opção já salva. --}}
    @if ($podeEditar)
        <details class="relative">
            <summary class="{{ $icone }}" title="Reagendar" aria-label="Reagendar"><x-icone nome="calendario" pequeno /></summary>
            <form method="POST" action="{{ route('tarefas.reagendar', $tarefa) }}" class="{{ $painel }}">
                @csrf
                <input type="hidden" name="voltar" value="{{ $voltar }}">
                <p class="font-medium text-titulo">Reagendar</p>
                <div class="space-y-2">
                    <button type="submit" name="opcao" value="hoje" class="block w-full rounded-pill bg-areia-clara px-4 py-2 text-left text-titulo hover:bg-acento-suave">Reagendar para hoje</button>
                    <button type="submit" name="opcao" value="amanha" class="block w-full rounded-pill bg-areia-clara px-4 py-2 text-left text-titulo hover:bg-acento-suave">Reagendar para amanhã</button>
                    <button type="submit" name="opcao" value="proxima_segunda" class="block w-full rounded-pill bg-areia-clara px-4 py-2 text-left text-titulo hover:bg-acento-suave">Reagendar para próxima segunda</button>
                </div>
                <div class="space-y-2">
                    <input type="date" name="data" aria-label="Outra data" class="block w-full rounded-pill bg-areia-clara px-4 py-2 outline-none">
                    <button type="submit" name="opcao" value="data" class="block w-full rounded-pill bg-acento px-4 py-2 text-left text-titulo hover:bg-acento-texto">Reagendar para outra data</button>
                </div>
            </form>
        </details>
    @endif

    {{-- Lápis: formulário de edição em lightbox. --}}
    @if ($podeEditar)
        <a data-lightbox href="{{ route('tarefas.edit', $tarefa) }}" class="{{ $icone }}" title="Editar" aria-label="Editar tarefa"><x-icone nome="editar" pequeno /></a>
    @endif

    {{-- X vermelho: exclusão comum (lixeira), com motivo. --}}
    @can('tarefas.excluir')
        <details class="relative">
            <summary class="{{ $icone }} text-red-700 hover:bg-red-50" title="Excluir" aria-label="Excluir tarefa"><x-icone nome="cancelar" pequeno /></summary>
            <form method="POST" action="{{ route('tarefas.destroy', $tarefa) }}" class="{{ $painel }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="voltar" value="{{ $voltar }}">
                <p class="text-texto">A tarefa vai para a lixeira. Só o administrador restaura.</p>
                <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="w-full rounded-pill bg-areia-clara px-3 py-2 outline-none">
                <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-superficie hover:bg-red-800">Excluir tarefa</button>
            </form>
        </details>
    @endcan

    {{-- Lixeira: só administrador. Exclusão definitiva com motivo. --}}
    @can('aprovar-exclusao-definitiva')
        <details class="relative">
            <summary class="{{ $icone }} text-red-700 hover:bg-red-50" title="Excluir definitivamente" aria-label="Excluir definitivamente"><x-icone nome="lixeira" pequeno /></summary>
            <form method="POST" action="{{ route('tarefas.excluir-definitivamente', $tarefa) }}" class="{{ $painel }}">
                @csrf
                <input type="hidden" name="voltar" value="{{ $voltar }}">
                <p class="text-texto">Exclusão definitiva: não há como restaurar. Informe o motivo.</p>
                <input name="motivo" required maxlength="500" placeholder="Motivo" class="w-full rounded-pill bg-areia-clara px-3 py-2 outline-none">
                <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-superficie hover:bg-red-800">Excluir definitivamente</button>
            </form>
        </details>
    @endcan
</div>
