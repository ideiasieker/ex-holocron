{{-- Seletor de etiquetas: botão abre a lista; clicar numa etiqueta aplica ou retira. Novas etiquetas são criadas em Configurações. --}}
{{-- $em: "processo", "evento"... Só mostra as etiquetas que podem ser usadas nesse tipo de registro. --}}
{{-- formId: id do formulário, quando o seletor fica fora dele (ex.: no cabeçalho da página). --}}
{{-- salvarAoAlterar: envia o formulário a cada etiqueta aplicada ou retirada. --}}
{{-- compacto: sem título e com chips e botão menores (lista de processos). --}}
{{-- apenasIcone: sem título e sem texto no botão, só o ícone (leitura da publicação, pedido de 04/11/2026). --}}
@props(['selecionadas' => [], 'em' => null, 'formId' => null, 'salvarAoAlterar' => false, 'compacto' => false, 'apenasIcone' => false])
@php
    // Um único padrão no sistema: só o ícone da etiqueta, sem título nem chips na tela.
    $apenasIcone = true;
    $compacto = false;
@endphp

@php
    $marcadas = array_map('intval', (array) old('etiquetas', $selecionadas));
    $todas = \App\Models\Etiqueta::ativas(\App\Enums\MostrarEtiquetaEm::tryFrom((string) $em));
    $opcoes = $todas->map(fn (\App\Models\Etiqueta $etiqueta): array => [
        'id' => $etiqueta->id,
        'nome' => $etiqueta->nome,
        'cor' => $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO,
        'texto' => $etiqueta->corDoTexto(),
    ])->values();
    $iniciais = $opcoes->filter(fn (array $opcao): bool => in_array($opcao['id'], $marcadas, true))->values();
@endphp

<div @class(['mb-4' => ! $compacto]) x-data="seletorEtiquetas(@js($opcoes), @js($iniciais), @js((bool) $salvarAoAlterar))" @click.outside="aberto = false" @keydown.escape.window="aberto = false">
    @unless ($compacto || $apenasIcone)
        <p class="mb-1 block text-base font-medium">Etiquetas</p>
    @endunless

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="aberto = ! aberto" :aria-expanded="aberto" @class(['inline-flex items-center gap-2 rounded-pill bg-areia-clara text-base font-medium text-titulo hover:bg-acento-suave', 'px-2 py-0.5' => $compacto, 'px-4 py-2' => ! $compacto && ! $apenasIcone, 'p-2' => $apenasIcone])
            @if ($apenasIcone) aria-label="Etiquetas" title="Etiquetas" @endif>
            <x-icone nome="etiqueta" pequeno />
            @unless ($apenasIcone)
                {{ $compacto ? 'Etiquetar' : 'Etiquetas' }}
            @endunless
        </button>

        {{-- Modo só ícone: as etiquetas aparecem na coluna da tabela, não aqui. --}}
        @unless ($apenasIcone)
            <template x-for="etiqueta in selecionadas" :key="etiqueta.id">
                <span @class(['inline-flex items-center gap-1 rounded-pill text-[calc(1rem_-_4px)] font-bold', 'py-0.5 pl-2 pr-0.5' => $compacto, 'py-1 pl-3 pr-1' => ! $compacto]) :style="`background-color: ${etiqueta.cor}; color: ${etiqueta.texto}`">
                    <span x-text="etiqueta.nome"></span>
                    <button type="button" @click="retirar(etiqueta.id)" class="rounded-pill p-0.5 hover:opacity-80" :aria-label="`Retirar a etiqueta ${etiqueta.nome}`" title="Retirar">
                        <x-icone nome="cancelar" pequeno />
                    </button>
                </span>
            </template>
        @endunless

        <template x-for="etiqueta in selecionadas" :key="'campo-' + etiqueta.id">
            <input type="hidden" name="etiquetas[]" :value="etiqueta.id" @if ($formId) form="{{ $formId }}" @endif>
        </template>
    </div>

    <div x-cloak x-show="aberto" x-transition.opacity class="relative z-20">
        <div class="absolute left-0 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-card bg-superficie p-2 shadow-suave ring-1 ring-borda">
            @if ($opcoes->isEmpty())
                <p class="px-3 py-2 text-base text-texto-secundario">Nenhuma etiqueta cadastrada para este registro. Cadastre em Configurações › Sistema › Etiquetas.</p>
            @else
                <div x-data="{ busca: '' }">
                <input type="search" x-model="busca" placeholder="Buscar etiqueta" aria-label="Buscar etiqueta" class="mb-2 block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                <ul class="max-h-72 space-y-1 overflow-y-auto">
                    <template x-for="opcao in opcoes" :key="opcao.id">
                        <li x-show="opcao.nome.toLowerCase().includes(busca.trim().toLowerCase())">
                            <button type="button" @click="alternar(opcao)" class="flex w-full items-center gap-3 rounded-pill px-3 py-2 text-left text-base hover:bg-areia-clara" :aria-pressed="marcada(opcao.id)">
                                <span class="size-3 shrink-0 rounded-sm" :style="`background-color: ${opcao.cor}`" aria-hidden="true"></span>
                                <span class="flex-1" :class="marcada(opcao.id) && 'font-medium text-titulo'" x-text="opcao.nome"></span>
                                <span x-show="marcada(opcao.id)" class="text-acento-forte" aria-hidden="true">✓</span>
                            </button>
                        </li>
                    </template>
                </ul>
                </div>
                <div class="mt-2 flex items-center justify-between border-t border-borda px-3 pt-2 text-base">
                    <span class="text-texto-secundario" x-text="selecionadas.length + ' aplicada(s)'"></span>
                    <button type="button" @click="retirarTodas()" x-show="selecionadas.length > 0" class="text-acento-forte hover:underline">Retirar todas</button>
                </div>
            @endif

            @can('configuracoes.editar')
                <div class="mt-2 border-t border-borda px-3 pt-2 text-base">
                    <a href="{{ route('configuracoes.listas.index', 'etiquetas') }}" class="inline-flex items-center gap-2 text-acento-forte hover:underline">
                        <x-icone nome="engrenagem" pequeno /> Gerenciar etiquetas
                    </a>
                </div>
            @endcan
        </div>
    </div>

    @error('etiquetas') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
</div>
