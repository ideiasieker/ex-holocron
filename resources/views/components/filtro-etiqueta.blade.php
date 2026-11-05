{{-- Filtro por etiqueta nas listas. Envia o formulário ao mudar. --}}
{{-- icone: mostra só um botão com o ícone de etiqueta. Várias etiquetas podem ser marcadas; cada clique já aplica o filtro e a lista continua aberta. --}}
@props(['etiquetas', 'atual' => null, 'icone' => false, 'atuais' => []])

@if ($etiquetas->isNotEmpty())
    @if ($icone)
        <div class="relative"
            x-data="{
                aberto: sessionStorage.getItem('filtroEtiquetasAberto') === '1',
                busca: '',
                selecionadas: @js(array_values(array_map('intval', $atuais))),
                alternar(id) {
                    this.selecionadas = this.selecionadas.includes(id) ? this.selecionadas.filter((item) => item !== id) : [...this.selecionadas, id];
                    this.aplicar();
                },
                limpar() {
                    this.selecionadas = [];
                    this.aplicar();
                },
                aplicar() {
                    sessionStorage.setItem('filtroEtiquetasAberto', '1');

                    // Aplica o filtro sem recarregar a página: a lista é trocada e a etiqueta fica como estava.
                    // Espera o Alpine atualizar os campos ocultos: sem isso, o envio levaria a seleção anterior.
                    this.$nextTick(() => {
                        const formulario = this.$el.closest('form');
                        const parametros = new URLSearchParams(new FormData(formulario));
                        window.navegarSemRecarregar(formulario.action + '?' + parametros.toString());
                    });
                },
            }"
            x-init="sessionStorage.removeItem('filtroEtiquetasAberto')"
            @click.outside="aberto = false"
            @keydown.escape.window="aberto = false">
            <button
                type="button"
                @click="aberto = ! aberto"
                :aria-expanded="aberto"
                aria-label="Filtrar por etiqueta"
                title="Etiquetas"
                class="inline-flex items-center rounded-pill bg-areia-clara px-3 py-2 text-base text-titulo hover:bg-acento-suave {{ $atuais !== [] ? 'ring-2 ring-acento-texto' : '' }}"
            >
                <x-icone nome="etiqueta" pequeno />
            </button>

            {{-- Os valores marcados vão no envio do formulário. --}}
            <template x-for="id in selecionadas" :key="id">
                <input type="hidden" name="etiquetas[]" :value="id">
            </template>

            <div x-show="aberto" x-cloak class="absolute right-0 z-20 mt-2 max-h-80 w-72 overflow-y-auto rounded-card bg-superficie p-2 shadow-suave ring-1 ring-borda">
                <input type="search" x-model="busca" placeholder="Consultar etiqueta" aria-label="Consultar etiqueta" class="mb-2 block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">

                <button type="button" x-show="selecionadas.length > 0" @click="limpar()" class="mb-1 w-full rounded-pill px-3 py-1 text-left text-base text-texto-secundario hover:bg-areia-clara">Limpar seleção</button>

                @foreach ($etiquetas as $etiqueta)
                    <div class="flex items-center gap-2 rounded-pill px-3 py-1 hover:bg-areia-clara"
                        x-show="busca.trim() === '' || @js(mb_strtolower($etiqueta->nome)).includes(busca.trim().toLowerCase())">
                        <button type="button" @click="alternar({{ $etiqueta->id }})" :aria-pressed="selecionadas.includes({{ $etiqueta->id }})" class="flex flex-1 items-center gap-2 text-left text-base">
                            <span class="size-3 shrink-0 rounded-sm" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}" aria-hidden="true"></span>
                            <span>{{ $etiqueta->nome }}</span>
                        </button>
                        <button type="button" x-show="selecionadas.includes({{ $etiqueta->id }})" @click="alternar({{ $etiqueta->id }})" aria-label="Remover o filtro {{ $etiqueta->nome }}" title="Remover do filtro" class="shrink-0 rounded-pill p-1 text-texto-secundario hover:bg-areia">
                            <x-icone nome="cancelar" pequeno />
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div>
            <label for="etiqueta" class="mb-1 block text-base font-medium">Etiqueta</label>
            <select id="etiqueta" name="etiqueta" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todas</option>
                @foreach ($etiquetas as $etiqueta)
                    <option value="{{ $etiqueta->id }}" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}; color: {{ $etiqueta->corDoTexto() }}" @selected((int) $atual === $etiqueta->id)>{{ $etiqueta->nome }}</option>
                @endforeach
            </select>
        </div>
    @endif
@endif
