@php
    $dataBr = fn (?string $data): ?string => filled($data) ? \Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : null;
    $rotuloStatus = ['na_fila' => 'Na fila', 'consultando' => 'Consultando', 'pronto' => 'Pronto', 'erro' => 'Erro', 'fora_do_filtro' => 'Fora do tribunal escolhido', 'pausado' => 'Pausado (limite do DataJud)'];
@endphp
    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <div class="overflow-x-auto">
            <table class="lista-cartoes w-full text-left text-base">
                <thead class="text-texto-suave">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Número</th>
                        <th class="py-2 pr-4 font-medium">Status</th>
                        <th class="py-2 pr-4 font-medium">Tribunal</th>
                        <th class="py-2 pr-4 font-medium">Órgão</th>
                        <th class="py-2 pr-4 font-medium">Classe</th>
                        <th class="py-2 pr-4 font-medium">Última comunicação</th>
                        <th class="py-2 font-medium">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($itens as $item)
                        @php
                            $resumo = $item['resumo'] ?? [];
                            $linha = [
                                'numero_cnj' => $item['numero_cnj'],
                                'tribunal' => $resumo['tribunal'] ?? null,
                                'orgao_julgador' => $resumo['orgao_julgador'] ?? null,
                                'classe' => $resumo['classe'] ?? null,
                            ];
                        @endphp
                        <tr class="hover:bg-areia-clara/60">
                            <td class="py-2 pr-4 whitespace-nowrap">{{ \App\Support\NumeroCnj::formatar($item['numero_cnj']) ?? $item['numero_cnj'] }}</td>
                            <td class="py-2 pr-4">
                                {{ $rotuloStatus[$item['status']] ?? 'Na fila' }}
                                @if ($item['status'] === 'erro')
                                    <span class="block text-texto-suave">{{ $item['erro'] ?? '' }}</span>
                                @endif
                                @if (! empty($item['erro_capa']))
                                    <span class="block text-texto-suave">Capa indisponível</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4">{{ $linha['tribunal'] ?? '—' }}</td>
                            <td class="py-2 pr-4">{{ $linha['orgao_julgador'] ?? '—' }}</td>
                            <td class="py-2 pr-4">{{ $linha['classe'] ?? '—' }}</td>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $dataBr($resumo['ultima_comunicacao'] ?? null) ?? '—' }}</td>
                            <td class="py-2">
                                @if ($item['status'] === 'pronto')
                                    @include('processos.consulta-acoes', ['linha' => $linha, 'existente' => $existentes[$item['numero_cnj']] ?? null, 'principal' => null])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($oab !== null)
        <section class="mt-8 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">OAB {{ $registro->parametros['oab'] ?? '' }}/{{ $registro->parametros['uf'] ?? '' }}
                <span class="text-base font-normal text-texto-suave">
                    @if ($oab['status'] === 'pronto') · {{ count($processosOab) }} processo(s)
                    @elseif ($oab['status'] === 'erro') · {{ $oab['erro'] ?? 'erro' }}
                    @else · {{ $rotuloStatus[$oab['status']] ?? 'Na fila' }}
                    @endif
                </span>
            </h2>
            @if ($oab['status'] === 'pronto' && $processosOab->isEmpty())
                <p class="text-base text-texto-secundario">Nenhuma comunicação no período.</p>
            @elseif ($oab['status'] === 'pronto')
                <div class="overflow-x-auto">
                    <table class="lista-cartoes w-full text-left text-base">
                        <thead class="text-texto-suave">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Tribunal</th>
                                <th class="py-2 pr-4 font-medium">Processo</th>
                                <th class="py-2 pr-4 font-medium">Classe</th>
                                <th class="py-2 pr-4 font-medium">Órgão</th>
                                <th class="py-2 pr-4 font-medium">Última</th>
                                <th class="py-2 font-medium">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($processosOab as $processo)
                                <tr class="hover:bg-areia-clara/60">
                                    <td class="py-2 pr-4">{{ $processo['tribunal'] ?? '—' }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $processo['numero_formatado'] ?? $processo['numero_cnj'] }}</td>
                                    <td class="py-2 pr-4">{{ $processo['classe'] ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $processo['orgao_julgador'] ?? '—' }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $dataBr($processo['ultima_disponibilizacao'] ?? null) ?? '—' }}</td>
                                    <td class="py-2">
                                        @include('processos.consulta-acoes', ['linha' => $processo, 'existente' => $existentes[$processo['numero_cnj']] ?? null, 'principal' => null])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
