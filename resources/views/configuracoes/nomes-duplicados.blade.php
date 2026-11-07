<x-layouts.app titulo="Nomes duplicados">
    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>Cadastros com nome igual, sem diferenciar acento nem maiúsculas. Contatos com CPF ou CNPJ não podem se repetir (o sistema já impede), então estes casos são para conferência.</p>
    </div>

    <section class="mb-8 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Contatos ({{ $contatos->count() }})</h2>
        @forelse ($contatos as $grupo)
            <div class="mb-4 border-b border-borda pb-3 last:border-0">
                <p class="mb-2 font-medium">{{ $grupo['contatos']->first()->nome }}</p>
                <ul class="space-y-1 text-base">
                    @foreach ($grupo['contatos'] as $contato)
                        <li>
                            <a href="{{ route('contatos.show', $contato) }}" class="text-titulo hover:underline">{{ $contato->nome }}</a>
                            · {{ $contato->cpf_cnpj ? $contato->cpfCnpjFormatado() : 'sem CPF/CNPJ' }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-base text-texto-secundario">Nenhum contato com nome repetido.</p>
        @endforelse
    </section>

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Processos ({{ $processos->count() }})</h2>
        @forelse ($processos as $grupo)
            <div class="mb-4 border-b border-borda pb-3 last:border-0">
                <p class="mb-2 font-medium">{{ $grupo['processos']->first()->titulo }}</p>
                <ul class="space-y-1 text-base">
                    @foreach ($grupo['processos'] as $processo)
                        <li><a href="{{ route('processos.show', $processo) }}" class="text-titulo hover:underline">{{ $processo->numeroCnjFormatado() ?? 'sem CNJ' }}</a></li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-base text-texto-secundario">Nenhum processo com título repetido.</p>
        @endforelse
    </section>
</x-layouts.app>
