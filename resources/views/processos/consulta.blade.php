@php
    $rotulo = 'mb-1 block text-base font-medium';
    $campo = 'w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $porNumero = $resultado['por_numero'];
    $capa = $porNumero['capa'] ?? null;
    $resumoNumero = $porNumero['resumo'] ?? null;
    $linhaNumero = $porNumero === null ? null : [
        'numero_cnj' => $porNumero['numero_cnj'],
        'tribunal' => $capa['tribunal'] ?? $resumoNumero['tribunal'] ?? null,
        'orgao_julgador' => $capa['orgaoJulgador']['nome'] ?? $resumoNumero['orgao_julgador'] ?? null,
        'classe' => $capa['classe']['nome'] ?? $resumoNumero['classe'] ?? null,
    ];
    $dataBr = fn (?string $data): ?string => filled($data) ? \Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : null;
@endphp

<x-layouts.app titulo="Consultar processos">
    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>
            Consulta nos tribunais por OAB ou número CNJ. Nada é gravado: o cadastro e o vínculo só acontecem quando você confirma no formulário do processo.
        </p>
        @if ($principal)
            <p class="mt-2 text-base">
                Vínculos para o processo <a href="{{ route('processos.show', $principal) }}" class="font-medium text-titulo hover:underline">{{ $principal->numeroCnjFormatado() ?? 'extrajudicial' }}</a>.
            </p>
        @endif
    </div>

    <form method="POST" action="{{ route('processos.consulta.lote.store') }}" class="mb-6 grid gap-4 rounded-card bg-superficie p-4 shadow-suave print:hidden">
        @csrf
        <div>
            <label for="numeros" class="{{ $rotulo }}">Lote por número CNJ (até 40, separados por vírgula ou quebra de linha)</label>
            <textarea id="numeros" name="numeros" rows="3" class="{{ $campo }}" placeholder="0000000-00.0000.0.00.0000, 0000000-00.0000.0.00.0000">{{ old('numeros') }}</textarea>
            @error('numeros') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tribunal_lote" class="{{ $rotulo }}">Filtrar por tribunal (opcional)</label>
            <select id="tribunal_lote" name="tribunal" class="{{ $campo }}">
                <option value="">Todos os tribunais</option>
                @foreach ($tribunais as $tribunal)
                    <option value="{{ $tribunal }}" @selected(old('tribunal') === $tribunal)>{{ $tribunal }}</option>
                @endforeach
            </select>
            @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Consultar lote</button>
        </div>
    </form>

    <form method="GET" action="{{ route('processos.consulta') }}" class="mb-6 grid gap-4 rounded-card bg-superficie p-4 shadow-suave sm:grid-cols-6 print:hidden">
        @if ($principal)
            <input type="hidden" name="principal" value="{{ $principal->codigo_publico }}">
        @endif
        <div class="sm:col-span-2">
            <label for="oab" class="{{ $rotulo }}">Número da OAB</label>
            <input id="oab" name="oab" value="{{ $dados['oab'] ?? '' }}" inputmode="numeric" maxlength="20" class="{{ $campo }}">
            @error('oab') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="uf" class="{{ $rotulo }}">UF</label>
            <select id="uf" name="uf" class="{{ $campo }}">
                <option value="">—</option>
                @foreach ($ufs as $uf)
                    <option value="{{ $uf }}" @selected(($dados['uf'] ?? '') === $uf)>{{ $uf }}</option>
                @endforeach
            </select>
            @error('uf') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="tribunal" class="{{ $rotulo }}">Tribunal (opcional)</label>
            <select id="tribunal" name="tribunal" class="{{ $campo }}">
                <option value="">Todos</option>
                @foreach ($tribunais as $tribunal)
                    <option value="{{ $tribunal }}" @selected(($dados['tribunal'] ?? '') === $tribunal)>{{ $tribunal }}</option>
                @endforeach
            </select>
            @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-3">
            <label for="numero" class="{{ $rotulo }}">Número CNJ</label>
            <input id="numero" name="numero" value="{{ $dados['numero'] ?? '' }}" placeholder="0000000-00.0000.0.00.0000" maxlength="30" class="{{ $campo }}">
            @error('numero') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="inicio" class="{{ $rotulo }}">De</label>
            <input id="inicio" type="date" name="inicio" value="{{ $dados['inicio'] ?? now('America/Sao_Paulo')->subDays(180)->toDateString() }}" class="{{ $campo }}">
            @error('inicio') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="fim" class="{{ $rotulo }}">Até</label>
            <input id="fim" type="date" name="fim" value="{{ $dados['fim'] ?? now('America/Sao_Paulo')->toDateString() }}" class="{{ $campo }}">
            @error('fim') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
        <div class="flex items-end sm:col-span-6">
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Consultar</button>
            <span class="ml-4 text-base text-texto-suave">OAB: comunicações do período no DJEN, em todos os tribunais. Número: comunicações do DJEN e capa do DataJud.</span>
        </div>
    </form>

    @if ($resultado['erro'])
        <p class="mb-6 rounded-card bg-red-50 p-4 text-base text-red-800">{{ $resultado['erro'] }}</p>
    @endif

    @if ($porNumero !== null)
        <section class="mb-8 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Número {{ $porNumero['numero_formatado'] ?? $porNumero['numero_cnj'] }}</h2>

            @if ($capa === null && $resumoNumero === null)
                <p class="text-base text-texto-secundario">Nenhuma comunicação no DJEN e nenhuma capa no DataJud.</p>
            @else
                <dl class="grid gap-3 text-base sm:grid-cols-2">
                    <div><dt class="text-texto-suave">Tribunal</dt><dd>{{ $linhaNumero['tribunal'] ?? '—' }}</dd></div>
                    <div><dt class="text-texto-suave">Órgão julgador</dt><dd>{{ $linhaNumero['orgao_julgador'] ?? '—' }}</dd></div>
                    <div><dt class="text-texto-suave">Classe</dt><dd>{{ $linhaNumero['classe'] ?? '—' }}</dd></div>
                    <div><dt class="text-texto-suave">Data de ajuizamento</dt><dd>{{ $dataBr($capa['dataAjuizamento'] ?? null) ?? '—' }}</dd></div>
                    <div><dt class="text-texto-suave">Última comunicação (DJEN)</dt><dd>{{ $dataBr($resumoNumero['ultima_disponibilizacao'] ?? null) ?? '—' }}@if ($resumoNumero) ({{ $resumoNumero['comunicacoes'] }}) @endif</dd></div>
                    <div><dt class="text-texto-suave">Capa (DataJud)</dt><dd>{{ $capa ? 'encontrada' : 'não encontrada' }}</dd></div>
                </dl>
            @endif

            @if ($porNumero['erro_capa'])
                <p class="mt-3 text-base text-texto-suave">
                    Capa do DataJud indisponível: {{ $porNumero['erro_capa'] }}
                    <a href="{{ request()->fullUrl() }}" class="font-medium text-titulo hover:underline">Tentar capa de novo</a>
                </p>
            @endif

            <div class="mt-4 text-base">
                @include('processos.consulta-acoes', ['linha' => $linhaNumero, 'existente' => $existentes[$porNumero['numero_cnj']] ?? null, 'principal' => $principal])
            </div>
        </section>
    @endif

    @if ($resultado['por_oab'] !== null)
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Processos com comunicação para a OAB {{ $dados['oab'] }}/{{ $dados['uf'] ?? '' }}</h2>

            @if ($resultado['por_oab']->isEmpty())
                <p class="text-base text-texto-secundario">Nenhuma comunicação no período. A busca só encontra processos que tiveram publicação no DJEN.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="lista-cartoes w-full text-left text-base">
                        <thead class="text-texto-suave">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Tribunal</th>
                                <th class="py-2 pr-4 font-medium">Processo</th>
                                <th class="py-2 pr-4 font-medium">Classe</th>
                                <th class="py-2 pr-4 font-medium">Órgão</th>
                                <th class="py-2 pr-4 font-medium">Última</th>
                                <th class="py-2 pr-4 font-medium">Comunicações</th>
                                <th class="py-2 font-medium">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($resultado['por_oab'] as $linha)
                                <tr class="hover:bg-areia-clara/60">
                                    <td class="py-2 pr-4">{{ $linha['tribunal'] }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $linha['numero_formatado'] }}</td>
                                    <td class="py-2 pr-4">{{ $linha['classe'] }}</td>
                                    <td class="py-2 pr-4">{{ $linha['orgao_julgador'] }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $dataBr($linha['ultima_disponibilizacao']) }}</td>
                                    <td class="py-2 pr-4">{{ $linha['comunicacoes'] }} <span class="text-texto-suave">({{ implode(', ', $linha['tipos']) }})</span></td>
                                    <td class="py-2">
                                        @include('processos.consulta-acoes', ['linha' => $linha, 'existente' => $existentes[$linha['numero_cnj']] ?? null, 'principal' => $principal])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</x-layouts.app>
