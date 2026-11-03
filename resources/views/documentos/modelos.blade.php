<x-layouts.app titulo="Modelos">
    <p class="mb-4 max-w-3xl text-base text-texto-secundario">Modelos de documentos (.docx) do escritório, na pasta escolhida em Configurações › Integrações › OneDrive (sem escolha, DOCUMENTOS › MODELOS). Edite no Office (online ou no computador); o OneDrive guarda as versões. Área só dos administradores.</p>

    @if (! $conectado)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado.</p>
    @elseif ($erro)
        <p class="rounded-card bg-superficie p-6 text-base text-red-700 shadow-suave">{{ $erro }}</p>
    @elseif (! $pasta)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">A pasta de modelos ainda não foi escolhida. Escolha em Configurações › Integrações › OneDrive ("Escolher a pasta de modelos").</p>
    @else
        {{-- Explorador da pasta de modelos: entra nas subpastas sem recarregar a página. --}}
        <section
            class="overflow-hidden rounded-card bg-superficie shadow-suave"
            x-data="exploradorModelos(@js(route('documentos.modelos.itens')), @js($pasta['id']), 'Modelos')"
            x-init="carregar()"
        >
            <div class="flex flex-wrap items-center gap-2 border-b border-borda px-4 py-3 text-base">
                <nav aria-label="Caminho da pasta" class="flex flex-wrap items-center gap-1">
                    <template x-for="(passo, indice) in pilha" :key="passo.id + '-' + indice">
                        <span class="flex items-center gap-1">
                            <button type="button" class="rounded-pill px-2 py-1 hover:bg-areia-clara"
                                :class="indice === pilha.length - 1 ? 'font-semibold text-titulo' : 'text-acento-forte'"
                                @click="irPara(indice)" x-text="passo.nome"></button>
                            <span x-show="indice < pilha.length - 1" class="text-texto-suave" aria-hidden="true">›</span>
                        </span>
                    </template>
                </nav>
            </div>

            <p x-show="erro" x-cloak class="px-4 py-3 text-base text-red-700" role="alert" x-text="erro"></p>
            <p x-show="carregando" x-cloak class="px-4 py-3 text-base text-texto-secundario">Carregando…</p>

            <table x-show="!carregando && !erro" x-cloak class="w-full text-left text-base">
                <thead class="border-b border-borda text-texto-secundario">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Nome</th>
                        <th scope="col" class="hidden px-4 py-2 font-medium md:table-cell">Modificado</th>
                        <th scope="col" class="hidden px-4 py-2 text-right font-medium sm:table-cell">Tamanho</th>
                        <th scope="col" class="px-4 py-2"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="item in itens" :key="item.id">
                        <tr class="border-b border-borda last:border-0 hover:bg-areia-clara">
                            <td class="px-4 py-2">
                                <button x-show="item.pasta" type="button" @click="entrar(item)" class="flex items-center gap-3 text-left font-medium text-titulo hover:underline">
                                    <x-icone nome="pasta" class="size-5 text-acento-forte" />
                                    <span x-text="item.nome"></span>
                                </button>
                                <a x-show="!item.pasta" :href="item.abrir" target="_blank" rel="noopener" class="flex items-center gap-3 text-titulo hover:underline">
                                    <x-icone nome="documento" class="size-5 text-acento-forte" />
                                    <span x-text="item.nome"></span>
                                </a>
                            </td>
                            <td class="hidden px-4 py-2 text-texto-secundario md:table-cell" x-text="data(item.modificado)"></td>
                            <td class="hidden px-4 py-2 text-right text-texto-secundario sm:table-cell" x-text="item.pasta ? '—' : tamanho(item.tamanho)"></td>
                            <td class="px-4 py-2 text-right">
                                <a x-show="!item.pasta" :href="item.baixar" class="inline-flex items-center gap-1 rounded-pill px-3 py-1 text-acento-forte hover:bg-acento-suave">
                                    <x-icone nome="baixar" pequeno /> Baixar
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="itens.length === 0" x-cloak>
                        <td colspan="4" class="px-4 py-6 text-center text-texto-secundario">Esta pasta está vazia.</td>
                    </tr>
                </tbody>
            </table>
        </section>
    @endif
</x-layouts.app>
