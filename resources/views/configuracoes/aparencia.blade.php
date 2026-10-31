<x-layouts.app titulo="Aparência">
    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Identidade desta instalação</h2>
        <p class="mb-4 text-sm text-texto-secundario">Cada instalação do Holocron tem nome, logo e cores próprios, definidos no ambiente. A troca pela tela entra junto da revisão visual.</p>
        <dl class="grid gap-3 text-sm md:grid-cols-2">
            <div><dt class="text-texto-secundario">Nome</dt><dd class="font-medium">{{ config('app.name') }}</dd></div>
            <div><dt class="text-texto-secundario">Endereço</dt><dd class="font-medium">{{ config('app.url') }}</dd></div>
        </dl>
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Paleta (D36)</h2>
        <div class="grid grid-cols-2 gap-3 text-xs md:grid-cols-5">
            @foreach (['areia' => '#E5E5DF', 'areia-clara' => '#F2F2EE', 'superficie' => '#FFFFFF', 'texto' => '#595956', 'texto-secundario' => '#818C8B', 'acento' => '#A8A254', 'acento-texto' => '#8A8444', 'acento-forte' => '#6F6A32', 'acento-suave' => '#EFEEE3', 'titulo' => '#000000'] as $token => $cor)
                <div class="rounded-card p-3 shadow-suave" style="background: {{ $cor }}; color: {{ in_array($token, ['texto', 'texto-secundario', 'acento-forte', 'titulo', 'acento-texto'], true) ? '#FFFFFF' : '#595956' }}">
                    <p class="font-medium">{{ $token }}</p>
                    <p>{{ $cor }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.app>
