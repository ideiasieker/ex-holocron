<x-layouts.app titulo="Importação do Astrea">
    @php
        $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
        $rotulos = [
            \App\Models\RevisaoImportacao::PENDENTE => 'Pendente',
            \App\Models\RevisaoImportacao::APROVADO => 'Aprovado',
            \App\Models\RevisaoImportacao::REVISAR => 'Para revisar',
        ];
        $conta = fn (string $tipo, ?string $status = null): int => $contagens
            ->filter(fn ($linha) => $linha->entidade === $tipo && ($status === null || $linha->status === $status))
            ->sum('total');
        $totalPendentes = $contagens->where('status', \App\Models\RevisaoImportacao::PENDENTE)->sum('total');
    @endphp

    <p class="mb-6 text-sm text-texto-secundario">
        Revise os dados trazidos do Astrea. Só o administrador aprova. Registros aprovados ficam como estão; os marcados para revisar seguem para conferência.
        @if ($ultimaImportacao)
            Última atualização da importação: {{ \Illuminate\Support\Carbon::parse($ultimaImportacao)->format('d/m/Y H:i') }}.
        @endif
    </p>

    {{-- Resumo por tipo --}}
    <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-6">
        @foreach ($tipos as $chave => $rotulo)
            <div class="rounded-card bg-superficie p-4 shadow-suave">
                <p class="text-xs text-texto-secundario">{{ $rotulo }}</p>
                <p class="text-2xl font-semibold tabular-nums text-titulo">{{ $conta($chave) }}</p>
                <p class="text-xs text-texto-secundario">{{ $conta($chave, \App\Models\RevisaoImportacao::PENDENTE) }} pendentes · {{ $conta($chave, \App\Models\RevisaoImportacao::APROVADO) }} aprovados</p>
            </div>
        @endforeach
    </div>

    {{-- Filtros e aprovação em lote --}}
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('configuracoes.importacao-astrea.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
                <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todos</option>
                    @foreach ($tipos as $chave => $rotulo)
                        <option value="{{ $chave }}" @selected(($filtros['tipo'] ?? '') === $chave)>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Situação</label>
                <select id="status" name="status" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todas</option>
                    @foreach ($rotulos as $valor => $texto)
                        <option value="{{ $valor }}" @selected(($filtros['status'] ?? '') === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <form method="POST" action="{{ route('configuracoes.importacao-astrea.lote') }}" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="tipo" value="{{ $filtros['tipo'] ?? '' }}">
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto"
                onclick="return confirm('Aprovar todos os pendentes {{ isset($tipos[$filtros['tipo'] ?? '']) ? 'deste tipo' : 'de todos os tipos' }}? Essa ação registra você como aprovador.')">
                Aprovar todos os pendentes{{ isset($tipos[$filtros['tipo'] ?? '']) ? ' de '.mb_strtolower($tipos[$filtros['tipo']]) : '' }}
            </button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full min-w-[56rem] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Registro</th>
                    <th scope="col" class="px-4 py-3 font-medium">Código no Astrea</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                    <th scope="col" class="px-4 py-3 font-medium">Aprovado por</th>
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registros as $registro)
                    @php
                        $revisao = $registro->revisao;
                        $status = $revisao?->status ?? \App\Models\RevisaoImportacao::PENDENTE;
                    @endphp
                    <tr class="border-t border-borda hover:bg-areia-clara">
                        <td class="px-4 py-3">{{ $tipos[$registro->entidade] ?? $registro->entidade }}</td>
                        <td class="px-4 py-3 font-medium text-titulo">{{ \App\Http\Controllers\Configuracoes\ImportacaoAstreaController::rotuloDo($registro->referencia) }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-texto-secundario">{{ $registro->codigo_externo }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-pill px-3 py-1 text-xs font-medium',
                                'bg-acento-suave text-acento-forte' => $status === \App\Models\RevisaoImportacao::APROVADO,
                                'bg-amber-100 text-amber-800' => $status === \App\Models\RevisaoImportacao::REVISAR,
                                'bg-areia-clara' => $status === \App\Models\RevisaoImportacao::PENDENTE,
                            ])>{{ $rotulos[$status] ?? $status }}</span>
                        </td>
                        <td class="px-4 py-3 text-texto-secundario">
                            {{ $revisao?->aprovador?->name ?? '—' }}
                            @if ($revisao?->aprovado_em) <span class="block text-xs">{{ $revisao->aprovado_em->format('d/m/Y H:i') }}</span> @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($revisao)
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('configuracoes.importacao-astrea.aprovar', $revisao) }}">
                                        @csrf
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo hover:bg-acento-texto">Aprovar</button>
                                    </form>
                                    <details class="relative">
                                        <summary class="cursor-pointer rounded-pill bg-areia-clara px-3 py-1 text-xs font-medium text-acento-forte">Revisar</summary>
                                        <form method="POST" action="{{ route('configuracoes.importacao-astrea.revisar', $revisao) }}" class="absolute right-0 z-10 mt-2 w-72 rounded-card bg-superficie p-4 shadow-suave">
                                            @csrf
                                            <textarea name="observacao" rows="2" maxlength="500" placeholder="O que precisa conferir" class="mb-2 block w-full rounded-card bg-areia-clara px-3 py-2 text-sm outline-none"></textarea>
                                            <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo">Marcar para revisar</button>
                                        </form>
                                    </details>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nenhum registro importado para revisar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $registros->links() }}</div>
</x-layouts.app>
