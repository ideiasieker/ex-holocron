{{-- Cabeçalho de coluna ordenável da lista de processos. Recebe $chave e $rotulo. Com $rotulo vazio, $acessivel dá o nome para leitores de tela. --}}
@php
    $ativa = $ordemAtual === $chave;
    $proximaDirecao = $ativa && $direcaoAtual === 'asc' ? 'desc' : 'asc';
@endphp
<th scope="col" class="px-3 py-3 font-medium whitespace-nowrap" @if ($ativa) aria-sort="{{ $direcaoAtual === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ request()->fullUrlWithQuery(['ordem' => $chave, 'direcao' => $proximaDirecao, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-titulo">
        @if (($rotulo ?? '') === '')
            <span class="sr-only">{{ $acessivel ?? '' }}</span>
        @else
            {{ $rotulo }}
        @endif
    </a>
</th>
