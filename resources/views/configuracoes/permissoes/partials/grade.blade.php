{{-- Grade de permissões: um bloco recolhível por menu, uma linha por item. $modo = perfil | usuario. --}}

@foreach ($grade['blocos'] as $bloco)
    <details class="mb-3 rounded-card bg-superficie shadow-suave" @if ($bloco['estado'] === 'aberto') open @endif>
        <summary class="cursor-pointer select-none px-4 py-3 font-semibold text-titulo">
            {{ $bloco['rotulo'] }} <span class="font-normal text-texto-secundario">({{ count($bloco['linhas']) }} {{ count($bloco['linhas']) === 1 ? 'item' : 'itens' }})</span>
        </summary>
        <div class="overflow-x-auto px-4 pb-4">
            <table class="w-full text-base">
                <thead>
                    <tr class="border-b border-borda text-left text-texto-secundario">
                        <th scope="col" class="py-2 pr-2 font-medium">Item do menu</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Acessar o item</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Módulo</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Acessar módulo</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Criar</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Editar</th>
                        <th scope="col" class="py-2 font-medium">Excluir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borda">
                    @foreach ($bloco['linhas'] as $linha)
                        <tr class="hover:bg-areia-clara">
                            <td class="py-2 pr-2 font-medium text-titulo">{{ $linha['rotulo'] }}</td>
                            <td class="py-2 pr-2">@include('configuracoes.permissoes.partials.celula', ['celula' => $linha['acessar'], 'modo' => $modo, 'somenteLeitura' => $somenteLeitura])</td>
                            <td class="py-2 pr-2 text-texto-secundario">{{ $linha['modulo'] ?? '—' }}</td>
                            @if ($linha['celulas'] !== null)
                                @foreach (['acessar', 'criar', 'editar', 'excluir'] as $acao)
                                    <td class="py-2 pr-2">@include('configuracoes.permissoes.partials.celula', ['celula' => $linha['celulas'][$acao], 'modo' => $modo, 'somenteLeitura' => $somenteLeitura])</td>
                                @endforeach
                            @else
                                <td colspan="4" class="py-2 text-texto-secundario">Sem módulo próprio</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endforeach

@if ($grade['semMenu'] !== [])
    <details class="mb-3 rounded-card bg-superficie shadow-suave">
        <summary class="cursor-pointer select-none px-4 py-3 font-semibold text-titulo">
            Módulos sem item no menu <span class="font-normal text-texto-secundario">({{ count($grade['semMenu']) }})</span>
        </summary>
        <div class="overflow-x-auto px-4 pb-4">
            <table class="w-full text-base">
                <thead>
                    <tr class="border-b border-borda text-left text-texto-secundario">
                        <th scope="col" class="py-2 pr-2 font-medium">Módulo</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Acessar</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Criar</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Editar</th>
                        <th scope="col" class="py-2 font-medium">Excluir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borda">
                    @foreach ($grade['semMenu'] as $linha)
                        <tr class="hover:bg-areia-clara">
                            <td class="py-2 pr-2 font-medium text-titulo">{{ $linha['rotulo'] }}</td>
                            @foreach (['acessar', 'criar', 'editar', 'excluir'] as $acao)
                                <td class="py-2 pr-2">@include('configuracoes.permissoes.partials.celula', ['celula' => $linha['celulas'][$acao], 'modo' => $modo, 'somenteLeitura' => $somenteLeitura])</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endif
