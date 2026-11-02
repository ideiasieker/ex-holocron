<x-layouts.convidado titulo="Guarde seus códigos de recuperação">
    <p class="mb-4 text-base text-texto">
        Se perder o celular, use um destes códigos no lugar do código do aplicativo. Cada código vale uma única vez.
    </p>

    <p class="mb-4 rounded-pill bg-acento/15 px-4 py-3 text-base font-medium text-acento-forte">
        Esta é a única vez que os códigos aparecem. Anote ou imprima agora e guarde em local seguro.
    </p>

    <ul class="mb-6 grid grid-cols-2 gap-2 rounded-card bg-superficie shadow-suave p-4 font-mono text-base">
        @foreach ($codigos as $codigo)
            <li>{{ $codigo }}</li>
        @endforeach
    </ul>

    <a href="{{ route('inicio') }}" class="block w-full rounded-pill bg-acento px-4 py-2 text-center text-base font-semibold text-black hover:bg-acento-texto">
        Já guardei os códigos
    </a>
</x-layouts.convidado>
