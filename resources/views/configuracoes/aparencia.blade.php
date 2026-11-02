<x-layouts.app titulo="Aparência">
    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-5">
            <h2 class="font-semibold text-titulo">Temas</h2>
            <p class="text-base text-texto-secundario">Escolha um tema pronto para o seu usuário. Você pode ajustar cores uma a uma logo abaixo. Etiquetas mantêm as cores definidas em Configurações › Listas.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($temas as $chave => $tema)
                @php
                    $paleta = $tema['cores'] ?: array_map(fn (array $cor): string => $cor['padrao'], $cores);
                    $emUso = $temaAtivo === $chave;
                @endphp
                <div @class([
                    'flex flex-col gap-4 rounded-card bg-areia-clara p-5',
                    'ring-2 ring-acento' => $emUso,
                ])>
                    <div class="flex overflow-hidden rounded-pill ring-1 ring-borda" aria-hidden="true">
                        @foreach (['superficie', 'sidebar', 'areia', 'acento', 'acento-forte', 'texto'] as $parte)
                            <span class="h-8 flex-1" style="background: {{ $paleta[$parte] }}"></span>
                        @endforeach
                    </div>
                    <div class="flex-1">
                        <p class="flex items-center gap-2 font-semibold text-titulo">
                            {{ $tema['rotulo'] }}
                            @if ($emUso)
                                <span class="rounded-pill bg-acento px-2 py-0.5 text-base font-medium text-titulo">Em uso</span>
                            @endif
                        </p>
                        <p class="text-base text-texto-secundario">{{ $tema['descricao'] }}</p>
                    </div>
                    @unless ($emUso)
                        <form method="POST" action="{{ route('configuracoes.aparencia.tema', $chave) }}">
                            @csrf
                            <button type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base font-medium text-titulo hover:bg-acento-suave">Aplicar tema</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        @if ($temaAtivo === 'personalizado')
            <p class="mt-4 text-base text-texto-secundario">Suas cores são personalizadas e não batem com nenhum tema pronto.</p>
        @endif
        @if ($personalizado)
            <form method="POST" action="{{ route('configuracoes.aparencia.restaurar') }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-base text-acento-forte hover:underline">Voltar ao tema atual</button>
            </form>
        @endif
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Personalizar cores</h2>
        <p class="mb-4 text-base text-texto-secundario">Ajuste cada cor do seu usuário. Ao salvar, valem as cores escolhidas aqui, mesmo depois de aplicar um tema.</p>

        <form method="POST" action="{{ route('configuracoes.aparencia.salvar') }}">
            @csrf
            @method('PUT')
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($cores as $chave => $cor)
                    <div class="flex items-center gap-3 rounded-card bg-superficie p-3">
                        <input id="cor-{{ $chave }}" type="color" name="cores[{{ $chave }}]" value="{{ $valores[$chave] }}"
                            class="h-10 w-14 cursor-pointer rounded-pill border border-borda bg-superficie">
                        <label for="cor-{{ $chave }}" class="flex-1 text-base">
                            <span class="block font-medium text-titulo">{{ $cor['rotulo'] }}</span>
                            <span class="block text-base text-texto-secundario">padrão {{ $cor['padrao'] }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar cores</button>
            </div>
        </form>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave"
        x-data="{ blocos: @js($painel), arrastando: null, mover(i, d) { const j = i + d; if (j < 0 || j >= this.blocos.length) return; [this.blocos[i], this.blocos[j]] = [this.blocos[j], this.blocos[i]]; }, soltar(destino) { if (this.arrastando === null || this.arrastando === destino) { this.arrastando = null; return; } const [item] = this.blocos.splice(this.arrastando, 1); this.blocos.splice(destino, 0, item); this.arrastando = null; } }">
        <h2 class="mb-1 font-semibold text-titulo">Tela inicial</h2>
        <p class="mb-4 text-base text-texto-secundario">Escolha quais blocos aparecem e a ordem em que aparecem na sua tela inicial.</p>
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
                        <span class="flex-1 text-base font-medium text-titulo" x-text="bloco.rotulo"></span>
                        <button type="button" @click="mover(i, -1)" class="rounded-pill px-2 py-1 text-base text-texto-secundario hover:bg-superficie" aria-label="Subir">↑</button>
                        <button type="button" @click="mover(i, 1)" class="rounded-pill px-2 py-1 text-base text-texto-secundario hover:bg-superficie" aria-label="Descer">↓</button>
                    </li>
                </template>
            </ul>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar tela inicial</button>
            </div>
        </form>
    </section>

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Identidade desta instalação</h2>
        <p class="mb-4 text-base text-texto-secundario">Cada instalação do Holocron tem nome, logo e cores próprios, definidos no ambiente. A troca pela tela entra junto da revisão visual.</p>
        <dl class="grid gap-3 text-base md:grid-cols-2">
            <div><dt class="text-texto-secundario">Nome</dt><dd class="font-medium">{{ config('app.name') }}</dd></div>
            <div><dt class="text-texto-secundario">Endereço</dt><dd class="font-medium">{{ config('app.url') }}</dd></div>
        </dl>
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Paleta padrão (D36)</h2>
        <div class="grid grid-cols-2 gap-3 text-base md:grid-cols-5">
            @foreach ($cores as $chave => $cor)
                <div class="rounded-card p-3 shadow-suave" style="background: {{ $cor['padrao'] }}; color: {{ in_array($chave, ['texto', 'texto-secundario', 'acento-forte', 'titulo', 'acento-texto'], true) ? '#FFFFFF' : '#595956' }}">
                    <p class="font-medium">{{ $chave }}</p>
                    <p>{{ $cor['padrao'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
