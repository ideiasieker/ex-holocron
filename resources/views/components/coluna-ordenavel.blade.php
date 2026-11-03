{{-- Cabeçalho de coluna que ordena a lista. Clicar alterna crescente e decrescente; os filtros são mantidos. --}}
@props(['campo', 'rotulo', 'alinhar' => 'left'])

@php
    $ordemAtual = request()->query('ordem');
    $direcaoAtual = strtolower((string) request()->query('direcao', ''));
    $ativo = $ordemAtual === $campo;
    $proxima = ($ativo && $direcaoAtual === 'asc') ? 'desc' : 'asc';
    $seta = $ativo ? ($direcaoAtual === 'desc' ? '▼' : '▲') : '';
@endphp

<th scope="col" @class(['px-4 py-2 font-medium', 'text-right' => $alinhar === 'right']) @if ($ativo) aria-sort="{{ $direcaoAtual === 'desc' ? 'descending' : 'ascending' }}" @endif>
    <a href="{{ request()->fullUrlWithQuery(['ordem' => $campo, 'direcao' => $proxima, 'page' => null]) }}"
        @class(['inline-flex items-center gap-1 hover:underline', 'text-titulo' => $ativo, 'text-texto-secundario' => ! $ativo])>
        {{ $rotulo }}
        <span class="text-base" aria-hidden="true">{{ $seta }}</span>
    </a>
</th>
