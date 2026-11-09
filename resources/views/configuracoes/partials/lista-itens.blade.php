    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Incluir {{ $definicao['singular'] }}</h2>

        <form method="POST" action="{{ route('configuracoes.listas.store', $lista) }}" class="flex flex-wrap items-end gap-4">
            @csrf

            <div class="min-w-64 flex-1">
                <label for="nome-novo" class="mb-1 block text-base font-medium">Nome</label>
                <input id="nome-novo" name="nome" required maxlength="80" value="{{ old('nome') }}" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
            </div>

            @if ($lista === 'qualificacoes')
                @include('configuracoes.partials.campos-qualificacao', ['qualificacao' => null])
            @endif

            @if ($lista === 'categorias-lancamento')
                <label class="flex items-center gap-2 pb-2 text-base">
                    <input type="checkbox" name="eh_salario" value="1" class="size-4 accent-acento-texto">
                    É salário
                </label>
            @endif

            @if ($lista === 'formas-pagamento')
                <label class="block text-base">
                    <span class="mb-1 block font-medium">Tipo da cobrança</span>
                    <select name="tipo" required class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                        <option value="">Escolha</option>
                        @foreach (\App\Enums\FormaCobranca::cases() as $tipoCobranca)
                            <option value="{{ $tipoCobranca->value }}" @selected(old('tipo') === $tipoCobranca->value)>{{ $tipoCobranca->rotulo() }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            @if ($lista === 'etiquetas')
                <div>
                    <label for="cor-nova" class="mb-1 block text-base font-medium">Cor</label>
                    <input id="cor-nova" type="color" name="cor" value="{{ old('cor', \App\Models\Etiqueta::COR_PADRAO) }}" class="h-9 w-16 cursor-pointer rounded-pill bg-areia-clara">
                </div>
                @include('configuracoes.partials.campos-etiqueta', ['etiqueta' => null, 'chave' => 'nova'])
            @endif

            <div class="w-32"><x-botao><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Incluir</x-botao></div>
        </form>
    </section>

    <section class="space-y-2">
        @forelse ($itens as $item)
            <article class="rounded-card bg-superficie p-4 shadow-suave" x-data="{ editando: false, excluindo: false }">
                <div class="flex flex-wrap items-center gap-3">
                    @if ($lista === 'etiquetas')
                        <div class="flex-1">
                            <p><x-etiquetas-chips :etiquetas="collect([$item])" @class(['line-through opacity-60' => ! $item->ativo]) /></p>
                            <p class="mt-1 text-base text-texto-secundario">
                                {{ $item->tipo->rotulo() }} · Mostrar em:
                                {{ $item->mostrar_em ? collect($item->mostrar_em)->map(fn (string $valor) => \App\Enums\MostrarEtiquetaEm::from($valor)->rotulo())->implode(', ') : 'todos' }}
                            </p>
                        </div>
                    @else
                        <p @class(['flex-1 font-medium', 'text-titulo' => $item->ativo, 'text-texto-suave line-through' => ! $item->ativo])>
                            {{ $item->nome }}
                        </p>
                    @endif

                    @if ($lista === 'qualificacoes')
                        @if ($item->representa_cliente)
                            <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-titulo">Torna o contato Cliente</span>
                        @endif
                    @endif

                    @if (method_exists($item, 'eDoSistema') && $item->eDoSistema())
                        <span class="rounded-pill bg-areia-clara px-3 py-1 text-base" title="Pode ser renomeado, mas não excluído nem desativado">Do sistema</span>
                    @endif

                    @unless ($item->ativo)
                        <span class="rounded-pill bg-areia px-3 py-1 text-base">Desativado</span>
                    @endunless

                    <button type="button" class="rounded-pill px-3 py-1 text-base text-titulo hover:bg-acento-suave" @click="editando = ! editando; excluindo = false"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</button>
                    <button type="button" class="rounded-pill px-3 py-1 text-base text-red-700 hover:bg-red-50" @click="excluindo = ! excluindo; editando = false"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Excluir</button>
                </div>

                <form x-cloak x-show="editando" method="POST" action="{{ route('configuracoes.listas.update', [$lista, $item->id]) }}" class="mt-4 flex flex-wrap items-end gap-4">
                    @csrf
                    @method('PUT')

                    <div class="min-w-64 flex-1">
                        <label class="mb-1 block text-base font-medium" for="nome-{{ $item->id }}">Nome</label>
                        <input id="nome-{{ $item->id }}" name="nome" required maxlength="80" value="{{ $item->nome }}" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                    </div>

                    @if ($lista === 'formas-pagamento')
                        <label class="block text-base">
                            <span class="mb-1 block font-medium">Tipo da cobrança</span>
                            <select name="tipo" required class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                                @foreach (\App\Enums\FormaCobranca::cases() as $tipoCobranca)
                                    <option value="{{ $tipoCobranca->value }}" @selected($item->tipo?->value === $tipoCobranca->value)>{{ $tipoCobranca->rotulo() }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif

                    @if ($lista === 'qualificacoes')
                        @include('configuracoes.partials.campos-qualificacao', ['qualificacao' => $item])
                    @endif

                    @if ($lista === 'categorias-lancamento')
                        <label class="flex items-center gap-2 pb-2 text-base">
                            <input type="checkbox" name="eh_salario" value="1" @checked($item->eh_salario) class="size-4 accent-acento-texto">
                            É salário
                        </label>
                    @endif

                    @if ($lista === 'etiquetas')
                        <div>
                            <label for="cor-{{ $item->id }}" class="mb-1 block text-base font-medium">Cor</label>
                            <input id="cor-{{ $item->id }}" type="color" name="cor" value="{{ $item->cor }}" class="h-9 w-16 cursor-pointer rounded-pill bg-areia-clara">
                        </div>
                        @include('configuracoes.partials.campos-etiqueta', ['etiqueta' => $item, 'chave' => $item->id])
                    @endif

                    <label class="flex items-center gap-2 pb-2 text-base">
                        <input type="checkbox" name="ativo" value="1" @checked($item->ativo) class="size-4 accent-acento-texto">
                        Ativo
                    </label>

                    <div class="w-32"><x-botao><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</x-botao></div>
                </form>

                <form x-cloak x-show="excluindo" method="POST" action="{{ route('configuracoes.listas.destroy', [$lista, $item->id]) }}" class="mt-4 flex flex-wrap items-end gap-4">
                    @csrf
                    @method('DELETE')

                    <div class="min-w-64 flex-1">
                        <label class="mb-1 block text-base font-medium" for="motivo-{{ $item->id }}">Motivo da exclusão</label>
                        <input id="motivo-{{ $item->id }}" name="motivo" required maxlength="500" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                    </div>

                    <div>
                        <button type="submit" class="rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Excluir</button>
                    </div>
                </form>
            </article>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum item cadastrado.</p>
        @endforelse
    </section>

    {{-- Excluídos: continuam guardados e podem ser restaurados (com o mesmo id e os mesmos dados). --}}
    @if ($excluidos->isNotEmpty())
        <section class="mt-8 space-y-2">
            <h2 class="text-base font-semibold text-titulo">Excluídos</h2>
            @foreach ($excluidos as $excluido)
                <article class="flex flex-wrap items-center justify-between gap-3 rounded-card bg-areia-clara p-4">
                    <div>
                        <p class="text-base font-medium text-texto-secundario">{{ $excluido->nome }}</p>
                        <p class="text-base text-texto-suave">Excluído{{ $excluido->excluido_em ? ' em '.$excluido->excluido_em->format('d/m/Y H:i') : '' }}{{ $excluido->motivo_exclusao ? ': '.$excluido->motivo_exclusao : '' }}</p>
                    </div>
                    @can('restaurar-registros')
                        <form method="POST" action="{{ route('configuracoes.listas.restaurar', [$lista, $excluido->id]) }}">
                            @csrf
                            <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Restaurar</button>
                        </form>
                    @endcan
                </article>
            @endforeach
        </section>
    @endif
