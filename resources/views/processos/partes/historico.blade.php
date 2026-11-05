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
                @if ($item instanceof \App\Models\Publicacao)
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-3 py-3 tabular-nums">{{ ($item->data_disponibilizacao ?? $item->coletado_em)->format('d/m/Y') }}</td>
                        <td class="px-3 py-3">{{ $item->tipo_ato ?: 'Publicação' }}</td>
                        <td class="px-3 py-3"><a data-lightbox href="{{ route('publicacoes.show', $item) }}" class="hover:underline">{{ \Illuminate\Support\Str::limit((string) $item->conteudo, 160) }}</a></td>
                        <td class="px-3 py-3">{{ $item->fonte->rotulo() }}</td>
                        <td class="px-3 py-3">{{ $item->fonte->rotulo() }}</td>
                    </tr>
                @else
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-3 py-3 tabular-nums">{{ $item->data->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-3">Movimentação</td>
                        <td class="px-3 py-3 whitespace-pre-line">{{ $item->descricao }}</td>
                        <td class="px-3 py-3">{{ $item->fonte === \App\Enums\FontePublicacao::Manual ? 'Manual' : $item->fonte->rotulo() }}</td>
                        <td class="px-3 py-3">{{ $item->fonte === \App\Enums\FontePublicacao::Manual ? '—' : $item->fonte->rotulo() }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="5" class="px-3 py-6 text-center text-texto-secundario">Nada no histórico ainda.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
