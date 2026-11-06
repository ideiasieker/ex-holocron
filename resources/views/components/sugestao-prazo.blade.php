@props(['sugestao', 'publicacao', 'erro' => null])

<div class="bg-superficie rounded-lg border border-borda p-6 space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="text-lg font-bold text-titulo">Sugestão de Prazo</h3>
        @if ($sugestao)
            <span class="inline-flex items-center rounded-md bg-areia-clara px-2 py-1 text-sm font-medium text-texto">
                Confiança: {{ number_format($sugestao->confianca * 100) }}%
            </span>
        @endif
    </div>

    @if ($erro)
        <div class="rounded-md bg-red-50 p-4 border border-red-200">
            <p class="text-sm text-red-700">{{ $erro }}</p>
        </div>
    @elseif ($sugestao)
        <div class="space-y-3">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-texto-secundario">Início</p>
                    <p class="font-medium text-titulo">
                        {{ $sugestao->data_inicio->format('d/m/Y') }}
                    </p>
                </div>

                <div>
                    <p class="text-texto-secundario">Dias</p>
                    <p class="font-medium text-titulo">
                        {{ $sugestao->dias }} dias {{ $sugestao->tipo_contagem === 'dias_uteis' ? 'úteis' : 'corridos' }}
                    </p>
                </div>

                <div class="col-span-2">
                    <p class="text-texto-secundario">Fim (com margem de 2 dias úteis)</p>
                    <p class="text-xl font-bold text-titulo">
                        {{ $sugestao->data_fim->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            <p class="text-sm text-texto-suave italic">
                {{ $sugestao->motivo_calculo }}
            </p>

            <div class="space-y-2">
                <form method="POST" action="{{ route('publicacoes.sugestao.criar', $publicacao) }}" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="w-full px-4 py-2 bg-acento text-titulo font-medium rounded-lg hover:bg-opacity-90 transition"
                    >
                        Confirmar e criar prazo
                    </button>
                </form>

                <button
                    x-data
                    @click="
                        fetch('{{ route('publicacoes.sugestao.completo', $publicacao) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
                            .then(r => r.json())
                            .then(data => {
                                // TODO: exibir modal com análise completa
                                console.log('Análise completa:', data);
                            })
                    "
                    class="w-full px-4 py-2 border border-borda text-texto font-medium rounded-lg hover:bg-page transition"
                >
                    Análise completa
                </button>
            </div>
        </div>
    @else
        <div class="text-center py-4">
            <p class="text-texto-suave">Carregando sugestão...</p>
        </div>
    @endif
</div>
