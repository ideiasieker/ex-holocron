{{-- Item da Agenda. Recebe $item e, opcional, $compacto (mês). --}}
@php
    $cores = [
        'evento' => 'bg-acento-suave text-acento-forte',
        'audiencia' => 'bg-amber-100 text-amber-900',
        'prazo' => 'bg-red-50 text-red-800',
        'tarefa' => 'bg-areia-clara text-texto',
    ];
    $compacto = $compacto ?? false;
@endphp

<a href="{{ $item['url'] }}" @class(['block rounded-pill px-3 py-1 text-base hover:ring-2 hover:ring-acento-texto', $cores[$item['tipo']], 'line-through opacity-60' => $item['cancelado'] ?? false]) title="{{ $item['titulo'] }}{{ $item['detalhe'] ? ' · '.$item['detalhe'] : '' }}">
    <span class="font-medium">{{ $item['dia_inteiro'] ? 'O dia inteiro · ' : $item['inicio']->format('H:i').' ' }}{{ $compacto ? \Illuminate\Support\Str::limit($item['titulo'], 24) : $item['titulo'] }}</span>
    @if (! $compacto && $item['detalhe'])
        <span class="block opacity-80">{{ $item['detalhe'] }}</span>
    @endif
    @if ($item['alerta'])
        <span class="ml-1 rounded-pill bg-superficie px-2 font-semibold text-red-700">{{ $item['alerta'] }}</span>
    @endif
</a>
