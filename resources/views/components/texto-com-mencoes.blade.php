{{-- Caixa de texto com menções: ao digitar "@", lista os usuários; escolher insere "@Nome Completo". --}}
@props(['name', 'rows' => 3, 'valor' => null])

@php $usuarios = \App\Support\Mencoes::usuarios()->map(fn ($usuario) => ['nome' => $usuario->name, 'busca' => $usuario->name_busca])->values(); @endphp

<div class="relative" x-data="{
    usuarios: @js($usuarios),
    termo: null,
    inicio: 0,
    ativo: 0,
    get opcoes() {
        if (this.termo === null) return [];
        const termo = this.termo.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        return this.usuarios.filter(u => u.busca.split(' ').some(p => p.startsWith(termo)) || u.busca.startsWith(termo)).slice(0, 8);
    },
    procurar() {
        const campo = this.$refs.campo;
        const antes = campo.value.slice(0, campo.selectionStart);
        const achado = antes.match(/(^|\s)@([\p{L}\p{N}.]*)$/u);
        this.termo = achado ? achado[2] : null;
        this.inicio = achado ? antes.length - achado[2].length - 1 : 0;
        this.ativo = 0;
    },
    escolher(usuario) {
        const campo = this.$refs.campo;
        const depois = campo.value.slice(campo.selectionStart);
        campo.value = campo.value.slice(0, this.inicio) + '@' + usuario.nome + ' ' + depois;
        const posicao = this.inicio + usuario.nome.length + 2;
        campo.focus();
        campo.setSelectionRange(posicao, posicao);
        this.termo = null;
    },
    tecla(evento) {
        if (! this.opcoes.length) return;
        if (evento.key === 'ArrowDown') { evento.preventDefault(); this.ativo = (this.ativo + 1) % this.opcoes.length; }
        if (evento.key === 'ArrowUp') { evento.preventDefault(); this.ativo = (this.ativo + this.opcoes.length - 1) % this.opcoes.length; }
        if (evento.key === 'Enter' || evento.key === 'Tab') { evento.preventDefault(); this.escolher(this.opcoes[this.ativo]); }
        if (evento.key === 'Escape') { this.termo = null; }
    },
}">
    <textarea x-ref="campo" name="{{ $name }}" rows="{{ $rows }}" required maxlength="5000"
        @input="procurar()" @click="procurar()" @keydown="tecla($event)" @blur="setTimeout(() => termo = null, 150)"
        {{ $attributes }}>{{ $valor }}</textarea>

    <ul x-cloak x-show="opcoes.length" class="absolute left-0 z-20 mt-1 w-72 rounded-card bg-superficie p-1 shadow-suave" role="listbox" aria-label="Mencionar usuário">
        <template x-for="(usuario, posicao) in opcoes" :key="usuario.nome">
            <li role="option" :aria-selected="posicao === ativo"
                @mousedown.prevent="escolher(usuario)"
                :class="posicao === ativo ? 'bg-acento-suave text-acento-forte' : ''"
                class="cursor-pointer rounded-pill px-3 py-1.5 text-base hover:bg-areia-clara">
                @<span x-text="usuario.nome"></span>
            </li>
        </template>
    </ul>
</div>
