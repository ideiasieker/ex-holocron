{{-- Anexos do OneDrive: navega pelas pastas que o usuário pode ver, busca pelo nome, envia um arquivo do computador para a pasta aberta e marca os arquivos. Envia "anexos_onedrive[]". --}}
<div class="space-y-2 text-base" x-data="{
    termo: '',
    resultados: [],
    itens: [],
    caminho: [],
    pastaAtual: '',
    selecionados: [],
    erro: '',
    enviando: false,
    navegando: false,
    async abrir(id = '') {
        this.navegando = true;
        this.termo = '';
        this.resultados = [];
        this.pastaAtual = id;
        const url = @js(route('mensagens.email.anexos.pastas')) + (id ? '?pasta=' + encodeURIComponent(id) : '');
        const resposta = await fetch(url, { headers: { Accept: 'application/json' } });
        const dados = await resposta.json();
        this.erro = dados.erro ?? '';
        this.itens = dados.itens ?? [];
        this.caminho = dados.caminho ?? [];
    },
    async buscar() {
        this.navegando = false;
        if (this.termo.trim().length < 2) { this.resultados = []; return; }
        const resposta = await fetch(@js(route('mensagens.email.anexos')) + '?q=' + encodeURIComponent(this.termo), { headers: { Accept: 'application/json' } });
        const dados = await resposta.json();
        this.erro = dados.erro ?? '';
        this.resultados = dados.arquivos ?? [];
    },
    async enviarArquivo(evento) {
        const arquivo = evento.target.files[0];
        if (! arquivo || ! this.pastaAtual) { return; }
        this.enviando = true;
        this.erro = '';
        const corpo = new FormData();
        corpo.append('pasta', this.pastaAtual);
        corpo.append('arquivo', arquivo);
        const resposta = await fetch(@js(route('mensagens.email.anexos.enviar')), {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: corpo,
        });
        const dados = await resposta.json();
        this.enviando = false;
        evento.target.value = '';
        if (! resposta.ok) { this.erro = dados.erro ?? dados.message ?? 'Não consegui enviar o arquivo.'; return; }
        this.selecionados = [...this.selecionados, { id: dados.id, nome: dados.nome }];
        this.abrir(this.pastaAtual);
    },
    alternar(arquivo) {
        const existe = this.selecionados.find((a) => a.id === arquivo.id);
        this.selecionados = existe ? this.selecionados.filter((a) => a.id !== arquivo.id) : [...this.selecionados, arquivo];
    },
}" x-init="abrir()">
    <span class="block font-medium">Anexos do OneDrive</span>
    <input x-model="termo" @input.debounce.400ms="buscar()" type="search" placeholder="Buscar arquivo pelo nome" aria-label="Buscar arquivo no OneDrive" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
    <p x-show="erro" x-text="erro" class="text-red-700"></p>

    <div x-show="!termo.trim()" class="space-y-1">
        <nav class="flex flex-wrap items-center gap-1 text-texto-secundario" aria-label="Caminho no OneDrive">
            <button type="button" class="hover:underline" @click="abrir()">Início</button>
            <template x-for="pasta in caminho" :key="pasta.id">
                <span class="flex items-center gap-1"><span>›</span><button type="button" class="hover:underline" x-text="pasta.name" @click="abrir(pasta.id)"></button></span>
            </template>
        </nav>
        <ul class="max-h-56 space-y-1 overflow-y-auto">
            <template x-for="item in itens" :key="item.id">
                <li>
                    <button type="button" x-show="item.pasta" @click="abrir(item.id)" class="flex w-full items-center gap-2 rounded-pill px-2 py-1 text-left hover:bg-acento-suave">
                        <span aria-hidden="true">📁</span><span x-text="item.nome"></span>
                    </button>
                    <label x-show="!item.pasta" class="flex items-center gap-2 px-2 py-1">
                        <input type="checkbox" :checked="selecionados.some((a) => a.id === item.id)" @change="alternar(item)" class="accent-acento-forte">
                        <span x-text="item.nome"></span>
                    </label>
                </li>
            </template>
        </ul>
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <label class="cursor-pointer rounded-pill bg-acento-suave px-3 py-1 text-acento-forte hover:bg-acento hover:text-titulo" :class="(! pastaAtual || enviando) && 'pointer-events-none opacity-50'">
                <span x-text="enviando ? 'Enviando…' : 'Enviar arquivo do computador para esta pasta'"></span>
                <input type="file" class="sr-only" :disabled="! pastaAtual || enviando" @change="enviarArquivo($event)">
            </label>
            <span x-show="! pastaAtual" class="text-texto-suave">Entre numa pasta para enviar.</span>
        </div>
    </div>

    <ul class="max-h-48 space-y-1 overflow-y-auto" x-show="termo.trim() && resultados.length">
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
