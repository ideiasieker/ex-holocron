{{-- Filtro de múltipla escolha da lista de tarefas. As marcações não enviam nada: o botão Aplicar, no fim do bloco, envia. --}}
{{-- Recebe: $rotulo, $nome (campo do formulário), $opcoes (valor => texto, já em ordem), $marcados (valores marcados). --}}
@php
    $marcadosTexto = array_map('strval', $marcados);
    $todosMarcados = $opcoes !== [] && count(array_intersect(array_map('strval', array_keys($opcoes)), $marcadosTexto)) === count($opcoes);
    $resumo = match (true) {
        $marcadosTexto === [] => 'nenhum',
        $todosMarcados => 'todos',
        default => count($marcadosTexto).' selecionado(s)',
    };
@endphp

<details class="relative shrink-0">
    <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-3 py-1.5 text-center whitespace-nowrap text-titulo">
        {{ $rotulo }}
    </summary>
    <div class="absolute left-0 z-10 mt-2 min-w-max space-y-1 whitespace-nowrap rounded-card bg-superficie p-3 shadow-suave ring-1 ring-borda">
        <label class="flex items-center gap-3 rounded-pill px-3 py-2 font-medium text-titulo hover:bg-areia-clara">
            <input
                type="checkbox"
                @checked($todosMarcados)
                @change="$el.closest('details').querySelectorAll('input[data-item]').forEach(item => item.checked = $el.checked)"
                class="accent-acento-forte"
            >
            {{ $todosMarcados ? 'Desmarcar todos' : 'Marcar todos' }}
        </label>

        <hr class="my-1 border-borda">

        @foreach ($opcoes as $valor => $texto)
            <label class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                <input type="checkbox" name="{{ $nome }}[]" value="{{ $valor }}" data-item @checked(in_array((string) $valor, $marcadosTexto, true)) class="accent-acento-forte">
                {{ $texto }}
            </label>
        @endforeach

<hr class="my-1 border-borda">
<button type="submit" data-personalizavel="inicio.botao_aplicar" class="block w-full rounded-pill bg-gray-200 px-4 py-2 text-left font-medium text-titulo hover:bg-gray-300">Aplicar</button>
    </div>
</details>
