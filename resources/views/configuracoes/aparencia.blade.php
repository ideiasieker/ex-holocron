<x-layouts.app titulo="Aparência">
    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-semibold text-titulo">Cores do ambiente</h2>
                <p class="text-sm text-texto-secundario">Cada usuário escolhe as próprias cores. Etiquetas mantêm as cores definidas em Configurações › Listas. Você pode voltar ao tema atual a qualquer momento.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('configuracoes.aparencia.teste') }}">
                    @csrf
                    <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-sm font-medium text-titulo hover:bg-acento-suave">Aplicar tema de teste</button>
                </form>
                @if ($personalizado)
                    <form method="POST" action="{{ route('configuracoes.aparencia.restaurar') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Voltar ao tema atual</button>
                    </form>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('configuracoes.aparencia.salvar') }}">
            @csrf
            @method('PUT')
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($cores as $chave => $cor)
                    <div class="flex items-center gap-3 rounded-card bg-superficie p-3">
                        <input id="cor-{{ $chave }}" type="color" name="cores[{{ $chave }}]" value="{{ $valores[$chave] }}"
                            class="h-10 w-14 cursor-pointer rounded-pill border border-borda bg-superficie">
                        <label for="cor-{{ $chave }}" class="flex-1 text-sm">
                            <span class="block font-medium text-titulo">{{ $cor['rotulo'] }}</span>
                            <span class="block text-xs text-texto-secundario">padrão {{ $cor['padrao'] }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Salvar cores</button>
            </div>
        </form>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave"
        x-data="{ blocos: @js($painel), arrastando: null, mover(i, d) { const j = i + d; if (j < 0 || j >= this.blocos.length) return; [this.blocos[i], this.blocos[j]] = [this.blocos[j], this.blocos[i]]; }, soltar(destino) { if (this.arrastando === null || this.arrastando === destino) { this.arrastando = null; return; } const [item] = this.blocos.splice(this.arrastando, 1); this.blocos.splice(destino, 0, item); this.arrastando = null; } }">
        <h2 class="mb-1 font-semibold text-titulo">Tela inicial</h2>
        <p class="mb-4 text-sm text-texto-secundario">Escolha quais blocos aparecem e a ordem em que aparecem na sua tela inicial.</p>
        <form method="POST" action="{{ route('configuracoes.aparencia.painel') }}">
            @csrf
            @method('PUT')
            <ul class="space-y-2">
                <template x-for="(bloco, i) in blocos" :key="bloco.chave">
                    <li class="flex items-center gap-3 rounded-card bg-areia-clara p-3"
                        draggable="true"
                        @dragstart="arrastando = i"
                        @dragend="arrastando = null"
                        @dragover.prevent
                        @drop.prevent="soltar(i)"
                        :class="arrastando === i && 'opacity-50'">
                        <span class="cursor-grab select-none text-lg leading-none text-texto-suave" aria-hidden="true" title="Arraste para reordenar">⠿</span>
                        <input type="hidden" :name="`blocos[${i}][chave]`" :value="bloco.chave">
                        <input type="checkbox" :name="`blocos[${i}][visivel]`" value="1" x-model="bloco.visivel" class="size-4 accent-acento-forte">
                        <span class="flex-1 text-sm font-medium text-titulo" x-text="bloco.rotulo"></span>
                        <button type="button" @click="mover(i, -1)" class="rounded-pill px-2 py-1 text-sm text-texto-secundario hover:bg-superficie" aria-label="Subir">↑</button>
                        <button type="button" @click="mover(i, 1)" class="rounded-pill px-2 py-1 text-sm text-texto-secundario hover:bg-superficie" aria-label="Descer">↓</button>
                    </li>
                </template>
            </ul>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Salvar tela inicial</button>
            </div>
        </form>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Identidade desta instalação</h2>
        <p class="mb-4 text-sm text-texto-secundario">Cada instalação do Holocron tem nome, logo e cores próprios, definidos no ambiente. A troca pela tela entra junto da revisão visual.</p>
        <dl class="grid gap-3 text-sm md:grid-cols-2">
            <div><dt class="text-texto-secundario">Nome</dt><dd class="font-medium">{{ config('app.name') }}</dd></div>
            <div><dt class="text-texto-secundario">Endereço</dt><dd class="font-medium">{{ config('app.url') }}</dd></div>
        </dl>
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Paleta padrão (D36)</h2>
        <div class="grid grid-cols-2 gap-3 text-xs md:grid-cols-5">
            @foreach ($cores as $chave => $cor)
                <div class="rounded-card p-3 shadow-suave" style="background: {{ $cor['padrao'] }}; color: {{ in_array($chave, ['texto', 'texto-secundario', 'acento-forte', 'titulo', 'acento-texto'], true) ? '#FFFFFF' : '#595956' }}">
                    <p class="font-medium">{{ $chave }}</p>
                    <p>{{ $cor['padrao'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
