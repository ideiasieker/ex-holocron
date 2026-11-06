<x-layouts.app titulo="Aparência">
    @if ($podeGerirAgenda)
    {{-- Cores da agenda: cada tipo de item em três situações (atrasado, dia da execução, data futura). --}}
    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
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
