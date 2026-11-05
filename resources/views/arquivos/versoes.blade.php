<x-layouts.app titulo="Versões do arquivo">
    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <h2 class="flex-1 font-semibold text-titulo">📄 {{ $arquivo['name'] }}</h2>
            <a data-personalizavel="arquivos.versoes.botao_voltar_a_pasta" href="{{ $voltar }}" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à pasta</a>
        </div>
        <p class="mb-4 text-base text-texto-secundario">O OneDrive guarda as versões anteriores a cada sobrescrita. Para restaurar uma versão, abra o arquivo no OneDrive.</p>
        <ul class="space-y-2 text-base">
            @forelse ($versoes as $versao)
                <li class="flex flex-wrap gap-3">
                    <span class="w-16 font-medium">{{ $loop->first ? 'Atual' : 'Versão '.$versao['id'] }}</span>
                    <span>{{ isset($versao['lastModifiedDateTime']) ? \Illuminate\Support\Carbon::parse($versao['lastModifiedDateTime'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') : '' }}</span>
                    <span class="text-texto-secundario">{{ $versao['lastModifiedBy']['user']['displayName'] ?? '' }}</span>
                </li>
            @empty
                <li class="text-texto-suave">Sem versões anteriores.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.app>
