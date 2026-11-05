{{-- Histórico do processo em tabela: data, descrição, conteúdo, fonte e usuário. Mais recente primeiro. --}}
<div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
    <table class="lista-cartoes w-full min-w-[48rem] text-left text-base">
        <thead class="bg-areia-clara text-texto-secundario">
            <tr class="border-b border-borda">
                <th scope="col" class="px-3 py-3 font-bold">Data</th>
                <th scope="col" class="px-3 py-3 font-bold">Descrição</th>
                <th scope="col" class="px-3 py-3 font-bold">Conteúdo</th>
                <th scope="col" class="px-3 py-3 font-bold">Fonte</th>
                <th scope="col" class="px-3 py-3 font-bold">Usuário</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-borda">
            @forelse ($linhaDoTempo as $item)
                <tr class="hover:bg-areia-clara">
                    <td class="whitespace-nowrap px-3 py-3 tabular-nums">{{ $item['data']->format($item['data']->format('H:i') === '00:00' ? 'd/m/Y' : 'd/m/Y H:i') }}</td>
                    <td class="px-3 py-3">{{ $item['descricao'] }}</td>
                    <td class="px-3 py-3 whitespace-pre-line">
                        @if ($item['link'])
                            <a data-lightbox href="{{ $item['link'] }}" class="hover:underline">{{ $item['conteudo'] }}</a>
                        @else
                            {{ $item['conteudo'] }}
                        @endif
                    </td>
                    <td class="px-3 py-3">{{ $item['fonte'] }}</td>
                    <td class="px-3 py-3">{{ $item['usuario'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-3 py-6 text-center text-texto-secundario">Nada no histórico ainda.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
