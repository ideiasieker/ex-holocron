<x-layouts.app titulo="Listas do sistema">
    <p class="mb-6 max-w-2xl text-texto-secundario">
        Valores usados nos cadastros. Só administradores veem esta tela. Itens desativados continuam nos registros antigos, mas deixam de aparecer para escolha.
    </p>

    @include('configuracoes.partials.abas-sistema')

    @if ($errors->any())
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $errors->first() }}</p>
    @endif

    @include('configuracoes.partials.lista-itens', ['lista' => $lista, 'definicao' => $definicao, 'itens' => $itens, 'excluidos' => $excluidos])
</x-layouts.app>
