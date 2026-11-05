<x-layouts.app titulo="Aparência">
    @if (auth()->user()->eAdministrador())
        {{-- Temas oferecidos: quais aparecem na lista de temas para os usuários. --}}
        <section data-personalizavel="configuracoes.aparencia.bloco_temas_oferecidos" class="mb-6 rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-temas-oferecidos">
            <h2 id="titulo-temas-oferecidos" class="font-semibold text-titulo">Temas oferecidos</h2>
            <p class="mb-4 text-base text-texto-secundario">Escolha quais temas os usuários podem usar. O tema padrão precisa estar entre os oferecidos.</p>
            <form method="POST" action="{{ route('configuracoes.aparencia.temas_oferecidos') }}" class="flex flex-wrap gap-4 text-base">
                @csrf
                @method('PUT')
                @foreach ($todosTemas as $chave => $tema)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="temas[]" value="{{ $chave }}" @checked(in_array($chave, $temasOferecidos, true)) class="accent-acento-forte">
                        {{ $tema['rotulo'] }}
                    </label>
                @endforeach
                <button data-personalizavel="configuracoes.aparencia.botao_salvar_temas_oferecidos" type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Salvar temas oferecidos</button>
            </form>
        </section>

        {{-- Tema padrão do escritório: vale para quem não escolheu cores próprias. --}}
        <section data-personalizavel="configuracoes.aparencia.bloco_tema_padrao_do_escritorio" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="font-semibold text-titulo">Tema padrão do escritório</h2>
            <p class="mb-4 text-base text-texto-secundario">Vale para quem não escolheu cores próprias. Atual: {{ $temaPadrao ? $temas[$temaPadrao]['rotulo'] : 'Atual (areia e oliva)' }}.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($temas as $chave => $tema)
                    <form method="POST" action="{{ route('configuracoes.aparencia.padrao', $chave) }}">
                        @csrf
                        <button type="submit" @class([
                            'rounded-pill px-4 py-2 text-base',
                            'bg-acento font-semibold text-titulo' => ($temaPadrao ?? 'atual') === $chave,
                            'bg-superficie ring-1 ring-acento-forte hover:bg-acento-suave' => ($temaPadrao ?? 'atual') !== $chave,
                        ])>{{ $tema['rotulo'] }}</button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif

    <section data-personalizavel="configuracoes.aparencia.bloco_temas" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-5">
            <h2 class="font-semibold text-titulo">Temas</h2>
            <p class="text-base text-texto-secundario">Escolha um tema pronto para o seu usuário. Você pode ajustar cores uma a uma logo abaixo. Etiquetas mantêm as cores definidas em Configurações › Listas.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($temas as $chave => $tema)
                @php
                    // Cores que o tema não define usam o padrão do sistema.
                    $paleta = array_merge(array_map(fn (array $cor): string => $cor['padrao'], $cores), $tema['cores']);
                    $emUso = $temaAtivo === $chave;
                @endphp
                <div @class([
                    'flex flex-col gap-4 rounded-card bg-areia-clara p-5',
                    'ring-2 ring-acento' => $emUso,
                ])>
                    <div class="flex overflow-hidden rounded-pill ring-1 ring-borda" aria-hidden="true">
                        @foreach (['superficie', 'sidebar', 'areia', 'acento', 'acento-forte', 'texto'] as $parte)
                            <span class="h-8 flex-1" style="background: {{ $paleta[$parte] }}"></span>
                        @endforeach
                    </div>
                    <div class="flex-1">
                        <p class="flex items-center gap-2 font-semibold text-titulo">
                            {{ $tema['rotulo'] }}
                            @if ($emUso)
                                <span class="rounded-pill bg-acento px-2 py-0.5 text-base font-medium text-titulo">Em uso</span>
                            @endif
                        </p>
                        <p class="text-base text-texto-secundario">{{ $tema['descricao'] }}</p>
                    </div>
                    @unless ($emUso)
                        <form method="POST" action="{{ route('configuracoes.aparencia.tema', $chave) }}">
                            @csrf
                            <button data-personalizavel="configuracoes.aparencia.botao_aplicar_tema" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-medium text-titulo hover:bg-acento-texto">Aplicar tema</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        @if ($temaAtivo === 'personalizado')
            <p class="mt-4 text-base text-texto-secundario">Suas cores são personalizadas e não batem com nenhum tema pronto.</p>
        @endif
        @if ($personalizado)
            <form method="POST" action="{{ route('configuracoes.aparencia.restaurar') }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-base text-acento-forte hover:underline">Voltar ao tema atual</button>
            </form>
        @endif
    </section>

    {{-- Cores de cada item de tela: salvas no tema Dashboard, para todos os usuários. Só o administrador. --}}
    @if ($podeGerirItens)
        <section data-personalizavel="configuracoes.aparencia.bloco_cores_dos_itens" class="mb-6 rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-itens"
            x-data="{ aba: @js(array_key_first(collect($itensPersonalizaveis)->groupBy('pagina')->all())) }">
            <h2 id="titulo-itens" class="mb-2 font-semibold text-titulo">Cores dos itens</h2>
            <p class="mb-3 text-base text-texto-secundario">Cada bloco e botão pode ter a sua cor, em cada tema. Escolha o tema abaixo: as cores salvas valem para quem estiver usando esse tema.</p>
            <nav class="mb-4 flex flex-wrap gap-2" aria-label="Tema das cores dos itens">
                @foreach ($todosTemas as $chaveTema => $tema)
                    <a href="{{ route('configuracoes.aparencia', ['tema' => $chaveTema]) }}"
                        @class([
                            'rounded-pill px-4 py-2 text-base font-medium',
                            'bg-acento text-titulo' => $temaDosItens === $chaveTema,
                            'bg-areia-clara text-texto-secundario hover:text-titulo' => $temaDosItens !== $chaveTema,
                        ])
                        @if ($temaDosItens === $chaveTema) aria-current="page" @endif>{{ $tema['rotulo'] }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('configuracoes.aparencia.itens') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="tema" value="{{ $temaDosItens }}">
                @php($itensPorPagina = collect($itensPersonalizaveis)->groupBy('pagina', preserveKeys: true))
                <div role="tablist" class="flex flex-wrap gap-2">
                    @foreach ($itensPorPagina as $pagina => $itens)
                        <button type="button" role="tab" x-on:click="aba = @js($pagina)" x-bind:aria-selected="aba === @js($pagina)"
                            x-bind:class="aba === @js($pagina) ? 'bg-acento text-titulo' : 'bg-areia-clara text-texto-secundario'"
                            class="rounded-pill px-4 py-2 text-base font-medium hover:text-titulo">{{ $pagina }}</button>
                    @endforeach
                </div>
                @foreach ($itensPorPagina as $pagina => $itens)
                    <div x-show="aba === @js($pagina)" role="tabpanel" class="grid gap-2 rounded-card bg-areia-clara p-3">
                        @foreach ($itens as $chave => $item)
                            <div class="flex items-center justify-between gap-3 text-base">
                                <label for="item-{{ $chave }}">{{ $item['rotulo'] }}</label>
                                <div class="flex items-center gap-3">
                                    <input id="item-{{ $chave }}" type="color" name="itens[{{ $chave }}]" value="{{ $itensSalvos[$chave] ?? $item['padrao'] }}" class="h-9 w-16 cursor-pointer rounded-pill bg-superficie">
                                    @foreach (\App\Support\ItensPersonalizaveis::partesDo($chave) as $parte)
                                        @continue($parte === 'fundo')
                                        @php($chaveParte = \App\Support\ItensPersonalizaveis::chave($chave, $parte))
                                        <label class="flex items-center gap-1 text-base text-texto-secundario">
                                            <input type="checkbox" name="usar[{{ $chaveParte }}]" value="1" @checked(isset($itensSalvos[$chaveParte])) class="accent-acento-forte">
                                            {{ match ($parte) { 'hover' => 'Ao passar o mouse', 'ativo' => 'Ativo', default => 'Borda' } }}
                                            <input type="color" name="itens[{{ $chaveParte }}]" value="{{ $itensSalvos[$chaveParte] ?? '#FFFFFF' }}" class="h-9 w-12 cursor-pointer rounded-pill bg-superficie">
                                        </label>
                                    @endforeach
                                    <button type="submit" form="restaurar-{{ $chave }}" class="rounded-pill px-3 py-1 text-base text-texto-secundario hover:bg-acento-suave hover:text-titulo">Restaurar padrão</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <button data-personalizavel="configuracoes.aparencia.botao_salvar_no_tema_dashboard" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar cores do tema {{ $todosTemas[$temaDosItens]['rotulo'] }}</button>
            </form>

            @foreach (collect($itensPersonalizaveis) as $chave => $item)
                <form id="restaurar-{{ $chave }}" method="POST" action="{{ route('configuracoes.aparencia.itens.restaurar', $chave) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="tema" value="{{ $temaDosItens }}">
                </form>
            @endforeach
        </section>
    @endif

    {{-- Cores da agenda do escritório: só administradores e advogado principal veem e alteram. --}}
    @if ($podeGerirAgenda)
    {{-- Cores da agenda: cada tipo de item em três situações (atrasado, dia da execução, data futura). --}}
    <section data-personalizavel="configuracoes.aparencia.bloco_cores_da_agenda" class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-semibold text-titulo">Cores da agenda</h2>
                <p class="text-base text-texto-secundario">Escolha a cor de cada tipo de item conforme a situação: atrasado (a data passou e ainda está em aberto), dia da execução (hoje) e data futura.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('configuracoes.aparencia.agenda') }}">
            @csrf
            @method('PUT')
            <div class="overflow-x-auto">
                <table class="lista-cartoes w-full text-left text-base">
                    <thead class="text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">Tipo</th>
                            @foreach ($estadosAgenda as $estado => $rotuloEstado)
                                <th scope="col" class="px-3 py-2 font-medium">{{ $rotuloEstado }}</th>
                            @endforeach
                            <th scope="col" class="px-3 py-2 font-medium">Prévia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tiposAgenda as $tipo => $rotuloTipo)
                            <tr>
                                <th scope="row" class="px-3 py-3 font-medium text-titulo">{{ $rotuloTipo }}</th>
                                @foreach ($estadosAgenda as $estado => $rotuloEstado)
                                    <td class="px-3 py-3">
                                        <label class="sr-only" for="agenda-{{ $tipo }}-{{ $estado }}">{{ $rotuloTipo }}: {{ $rotuloEstado }}</label>
                                        <input id="agenda-{{ $tipo }}-{{ $estado }}" type="color" name="agenda[{{ $tipo }}][{{ $estado }}]" value="{{ $coresAgenda[$tipo][$estado] }}"
                                            class="h-10 w-14 cursor-pointer rounded-pill border border-borda bg-superficie">
                                    </td>
                                @endforeach
                                <td class="px-3 py-3">
                                    <span class="inline-block rounded-pill px-3 py-1 text-base" style="background-color: {{ $coresAgenda[$tipo]['futuro'] }}; color: {{ \App\Support\CoresAgenda::textoPara($coresAgenda[$tipo]['futuro']) }}">{{ $rotuloTipo }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar cores da agenda</button>
            </div>
        </form>

        <form method="POST" action="{{ route('configuracoes.aparencia.agenda.restaurar') }}" class="mt-2">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-base text-acento-forte hover:underline">Voltar às cores padrão da agenda</button>
        </form>
    </section>
    @endif
</x-layouts.app>
