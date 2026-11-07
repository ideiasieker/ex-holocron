<x-layouts.app titulo="Listas do sistema">

    @include('configuracoes.partials.abas-sistema')

    @if ($errors->any())
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $errors->first() }}</p>
    @endif

    @include('configuracoes.partials.lista-itens', ['lista' => $lista, 'definicao' => $definicao, 'itens' => $itens, 'excluidos' => $excluidos])
</x-layouts.app>
