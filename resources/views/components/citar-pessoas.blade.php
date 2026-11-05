{{-- Campo de mensagem com citação: digite @ e um nome para escolher a pessoa. Envia "citados[]" com os ids. --}}
@props(['nome' => 'corpo', 'rows' => 4, 'placeholder' => null, 'valor' => '', 'id' => null, 'classe' => ''])

<div class="relative" x-data="{
    texto: @js((string) $valor),
    citados: [],
    sugestoes: [],
    buscaAtual: null,
    async verificar(el) {
        const ate = el.value.slice(0, el.selectionStart);
        const m = ate.match(/@([^\s@]{0,40})$/);
        if (! m) { this.sugestoes = []; this.buscaAtual = null; return; }
        this.buscaAtual = m[1];
        const resposta = await fetch(@js(route('mensagens.usuarios.buscar')) + '?q=' + encodeURIComponent(m[1]), { headers: { Accept: 'application/json' } });
        this.sugestoes = (await resposta.json()).usuarios ?? [];
    },
    escolher(el, usuario) {
        const inicio = el.selectionStart - (this.buscaAtual?.length ?? 0) - 1;
        this.texto = el.value.slice(0, inicio) + '@' + usuario.name + ' ' + el.value.slice(el.selectionStart);
        if (! this.citados.some((c) => c.id === usuario.id)) { this.citados.push(usuario); }
        this.sugestoes = [];
        this.buscaAtual = null;
        this.$nextTick(() => el.focus());
    },
}">
    <textarea
        name="{{ $nome }}"
        @if ($id) id="{{ $id }}" @endif
        rows="{{ $rows }}"
        required
        maxlength="20000"
        x-model="texto"
        @input="verificar($el)"
        @keydown.escape="sugestoes = []"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        class="{{ $classe }}"
    ></textarea>

    <ul x-show="sugestoes.length" x-cloak class="absolute z-20 mt-1 max-h-48 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
        <template x-for="usuario in sugestoes" :key="usuario.id">
            <li><button type="button" class="block w-full rounded-pill px-3 py-2 text-left hover:bg-acento-suave" @click="escolher($el.closest('div').querySelector('textarea'), usuario)" x-text="usuario.name"></button></li>
        </template>
    </ul>

    <template x-for="usuario in citados" :key="usuario.id">
        <input type="hidden" name="citados[]" :value="usuario.id">
    </template>
</div>
