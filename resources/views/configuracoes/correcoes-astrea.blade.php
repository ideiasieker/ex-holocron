<x-layouts.app titulo="Correções do Astrea">
    <p class="mb-6 max-w-3xl text-base text-texto-secundario">
        Envie o plano de correções gerado a partir dos arquivos do Astrea. O Astrea é a referência. Veja a prévia antes de aplicar.
        Itens marcados como <strong>manual</strong> (ex.: números repetidos no Astrea) só são aplicados se você marcar.
    </p>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif
    @if (session('ignorados'))
        <details class="mb-4 rounded-card bg-superficie p-4 text-base shadow-suave">
            <summary class="cursor-pointer font-semibold">Ignorados e motivo</summary>
            <ul class="mt-2 space-y-1">
                @foreach (session('ignorados') as $ignorado)
                    <li>{{ $ignorado['chave'] }}: {{ $ignorado['motivo'] }}</li>
                @endforeach
            </ul>
        </details>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <form method="POST" action="{{ route('configuracoes.correcoes-astrea.analisar') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-base">
                <span class="mb-1 block font-medium">Plano de correções (JSON)</span>
                <input name="arquivo" type="file" accept=".json,application/json" required class="block text-base">
            </label>
            <button data-personalizavel="configuracoes.correcoes_astrea.botao_ver_previa" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver prévia</button>
        </form>
    </section>

    @if ($analise !== null)
        @php
            $aplicaveis = collect($analise)->where('status', 'aplicavel');
            $manuais = $aplicaveis->where('manual', true);
        @endphp

        <section class="mb-4 grid gap-4 sm:grid-cols-3">
            <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Itens no plano</p><p class="text-2xl font-semibold">{{ count($analise) }}</p></div>
            <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Prontos para aplicar</p><p class="text-2xl font-semibold">{{ $aplicaveis->count() }}</p></div>
            <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Não aplicáveis (motivo na tabela)</p><p class="text-2xl font-semibold">{{ count($analise) - $aplicaveis->count() }}</p></div>
        </section>

        <form method="POST" action="{{ route('configuracoes.correcoes-astrea.aplicar') }}">
            @csrf
            <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
                <table class="lista-cartoes w-full min-w-[56rem] text-left text-base">
                    <thead class="text-base uppercase tracking-wide text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Aprovar</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                            <th scope="col" class="px-4 py-3 font-medium">ID Holocron</th>
                            <th scope="col" class="px-4 py-3 font-medium">Código Astrea</th>
                            <th scope="col" class="px-4 py-3 font-medium">Mudança</th>
                            <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($analise as $linha)
                            <tr class="hover:bg-areia-clara">
                                <td class="px-4 py-3">
                                    @if ($linha['status'] === 'aplicavel' && $linha['manual'])
                                        <input type="checkbox" name="aprovados[]" value="{{ $linha['chave'] }}" class="accent-acento-forte" aria-label="Aprovar {{ $linha['chave'] }}">
                                    @elseif ($linha['status'] === 'aplicavel')
                                        <span class="text-base text-texto-secundario">automático</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $linha['entidade'] }}@if ($linha['manual']) <span class="ml-1 rounded-pill bg-amber-100 px-2 py-0.5 text-base text-amber-800">manual</span>@endif</td>
                                <td class="px-4 py-3">{{ $linha['id'] }}</td>
                                <td class="px-4 py-3">{{ $linha['codigo'] }}</td>
                                <td class="px-4 py-3">{{ $linha['descricao'] }}</td>
                                <td class="px-4 py-3">{{ $linha['status'] === 'aplicavel' ? 'Pronto' : $linha['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"
                    onclick="return confirm('Aplicar {{ $aplicaveis->count() }} correções prontas? Os itens manuais só entram se marcados.')">Aplicar correções</button>
            </div>
        </form>
    @endif
</x-layouts.app>
