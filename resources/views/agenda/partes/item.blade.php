{{-- Item da Agenda. Recebe $item e, opcional, $compacto (mês). A cor vem das preferências do usuário (Aparência › Cores da agenda). --}}
@php
    $compacto = $compacto ?? false;
    // Concluído, encerrado ou cancelado: o título fica tachado.
    $tachado = ($item['status'] ?? 'aberto') !== 'aberto' || ($item['cancelado'] ?? false);
@endphp

{{-- Evento e tarefa abrem em lightbox; prazo e audiência seguem para a própria tela. --}}
<a href="{{ $item['url'] }}" @if (in_array($item['tipo'], ['evento', 'tarefa'], true)) data-lightbox @endif style="{{ \App\Support\CoresAgenda::estiloDoItem($item) }}" @class(['block rounded-pill px-3 py-1 text-base hover:ring-2 hover:ring-acento-texto', 'line-through opacity-60' => $tachado]) title="{{ $item['titulo'] }}{{ $item['detalhe'] ? ' · '.$item['detalhe'] : '' }}">
    <span class="font-medium">{{ $item['dia_inteiro'] ? 'O dia inteiro · ' : $item['inicio']->format('H:i').' ' }}{{ $compacto ? \Illuminate\Support\Str::limit($item['titulo'], 24) : $item['titulo'] }}</span>
    @if (! $compacto && $item['detalhe'])
        <span class="block opacity-80">{{ $item['detalhe'] }}</span>
    @endif
    @if ($item['alerta'])
        <span class="ml-1 rounded-pill bg-superficie px-2 font-semibold text-red-700">{{ $item['alerta'] }}</span>
    @endif
</a>
