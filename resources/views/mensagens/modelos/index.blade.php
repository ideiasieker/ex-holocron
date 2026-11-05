<x-layouts.app titulo="Modelos de mensagem" sem-titulo>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">Textos padrão para disparos e respostas, com formatação.</p>
        <a href="{{ route('mensagens.modelos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Novo modelo</a>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <th scope="col" class="px-4 py-3 font-medium">Nome</th>
                    <th scope="col" class="px-4 py-3 font-medium">Assunto</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                    <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($modelos as $modelo)
                    <tr class="hover:bg-areia-clara">
                        <td class="px-4 py-3 font-medium">{{ $modelo->nome }}</td>
                        <td class="px-4 py-3">{{ $modelo->assunto ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $modelo->ativo ? 'Ativo' : 'Inativo' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('mensagens.modelos.edit', $modelo) }}" class="text-acento-forte hover:underline">Editar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-texto-secundario">Nenhum modelo cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
