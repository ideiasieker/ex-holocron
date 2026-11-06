@props(['sugestao', 'publicacao'])

@if($sugestao && !($publicacao->prazo))
<div class="mb-6 p-4 rounded-lg bg-areia-clara border border-borda">
    <h3 class="font-semibold text-titulo mb-3">💡 Sugestão de Prazo Automática</h3>

    <div class="space-y-2 text-sm text-texto mb-4">
        <p><strong>Data final sugerida:</strong> {{ $sugestao->data_fim->format('d/m/Y') }}</p>
        <p class="text-xs italic">{{ $sugestao->motivo_calculo }}</p>
    </div>

    <div class="flex gap-2">
        <button
            type="button"
            @click="
                document.querySelector('[name=\"com_prazo\"]').checked = true;
                document.querySelector('[name=\"prazo[data_inicio]\"]').value = '{{ $sugestao->data_inicio->format('Y-m-d') }}';
                document.querySelector('[name=\"prazo[dias]\"]').value = '{{ $sugestao->dias }}';
                document.querySelector('[name=\"prazo[tipo_contagem]\"]').value = '{{ $sugestao->tipo_contagem }}';
                document.querySelector('[name=\"prazo[data_fim]\"]').value = '{{ $sugestao->data_fim->format('Y-m-d') }}';
                prazo = true;
                window.scrollTo(0, document.querySelector('[data-prazo-form]').offsetTop - 100);
            "
            class="px-3 py-2 bg-ativo text-white text-xs font-medium rounded hover:bg-texto transition"
        >
            Usar sugestão
        </button>
        <button
            type="button"
            @click="alert('Confira a publicação para validar os dados extraídos.')"
            class="px-3 py-2 text-titulo bg-white border border-ativo text-xs font-medium rounded hover:bg-areia-clara transition"
        >
            Ver análise completa
        </button>
    </div>
</div>
@endif
