{{-- O que o pedido de remarcação propõe. Recebe $solicitacao, $ePrazo e $usuarios. --}}
@php
    $proposto = $solicitacao->dados_propostos ?? [];
    $data = fn (?string $valor, string $formato = 'd/m/Y') => $valor ? \Illuminate\Support\Carbon::parse($valor)->format($formato) : null;
@endphp

<p class="mb-1 text-base">
    @if ($ePrazo)
        Novo fim: <span class="font-medium">{{ $data($proposto['data_fim'] ?? null) ?? '—' }}</span>
        · início {{ $data($proposto['data_inicio'] ?? null) ?? '—' }}
        · {{ $proposto['dias'] ?? '—' }} {{ ($proposto['tipo_contagem'] ?? '') === 'dias_uteis' ? 'dias úteis' : 'dias corridos' }}
        · responsável {{ $usuarios->firstWhere('id', (int) ($proposto['responsavel_id'] ?? 0))?->name ?? '—' }}
    @else
        Nova data: <span class="font-medium">{{ $data($proposto['data_hora'] ?? null, 'd/m/Y H:i') ?? '—' }}</span>
        · {{ \App\Enums\ModalidadeAudiencia::tryFrom((string) ($proposto['modalidade'] ?? ''))?->rotulo() }}
        {{ filled($proposto['local'] ?? null) ? ' · '.$proposto['local'] : '' }}
    @endif
</p>
