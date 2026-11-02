{{-- Anexos do OneDrive: busca pelo nome e marca os arquivos. Só pastas que o usuário pode ver. Envia "anexos_onedrive[]". --}}
<div class="space-y-2 text-base" x-data="{
    termo: '',
    resultados: [],
    selecionados: [],
    erro: '',
    async buscar() {
        if (this.termo.trim().length < 2) { this.resultados = []; return; }
        const resposta = await fetch(@js(route('mensagens.email.anexos')) + '?q=' + encodeURIComponent(this.termo), { headers: { Accept: 'application/json' } });
        const dados = await resposta.json();
        this.erro = dados.erro ?? '';
        this.resultados = dados.arquivos ?? [];
    },
    alternar(arquivo) {
        const existe = this.selecionados.find((a) => a.id === arquivo.id);
        this.selecionados = existe ? this.selecionados.filter((a) => a.id !== arquivo.id) : [...this.selecionados, arquivo];
    },
}">
    <span class="block font-medium">Anexos do OneDrive</span>
    <input x-model="termo" @input.debounce.400ms="buscar()" type="search" placeholder="Buscar arquivo pelo nome" aria-label="Buscar arquivo no OneDrive" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
    <p x-show="erro" x-text="erro" class="text-red-700"></p>
    <ul class="max-h-48 space-y-1 overflow-y-auto" x-show="resultados.length">
        <template x-for="arquivo in resultados" :key="arquivo.id">
            <li>
                <label class="flex items-center gap-2">
                    <input type="checkbox" :checked="selecionados.some((a) => a.id === arquivo.id)" @change="alternar(arquivo)" class="accent-acento-forte">
                    <span x-text="arquivo.nome"></span>
                </label>
            </li>
        </template>
    </ul>
    <ul class="space-y-1">
        <template x-for="arquivo in selecionados" :key="arquivo.id">
            <li class="flex items-center gap-2 text-texto-secundario">
                <span x-text="'Anexo: ' + arquivo.nome"></span>
                <input type="hidden" name="anexos_onedrive[]" :value="arquivo.id">
            </li>
        </template>
    </ul>
</div>
