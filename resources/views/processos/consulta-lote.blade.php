@php
    $dataBr = fn (?string $data): ?string => filled($data) ? \Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : null;
    $rotuloStatus = ['consultando' => 'Consultando', 'pronto' => 'Pronto', 'erro' => 'Erro', 'fora_do_filtro' => 'Fora do tribunal escolhido'];
@endphp

<x-layouts.app titulo="Consulta em lote">
    @unless ($concluido)
        <meta http-equiv="refresh" content="5">
    @endunless

    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>
            @if ($concluido)
                Consulta concluída. Nada foi gravado: o cadastro só acontece quando você confirma em "Cadastrar processo".
            @else
                Consultando os números em segundo plano. Esta página atualiza sozinha a cada 5 segundos.
            @endif
        </p>
        <p class="mt-2"><a href="{{ route('processos.consulta') }}" class="font-medium text-titulo hover:underline">Nova consulta</a></p>
    </div>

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
</x-layouts.app>
