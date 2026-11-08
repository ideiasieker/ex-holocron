{{-- Uma ação. Perfil: sim ou não. Usuário: padrão do perfil, liberar ou remover. Só a primeira linha de um módulo é editável. --}}
@if ($modo === 'perfil' && $celula['editavel'] && ! $somenteLeitura)
    <input type="hidden" name="{{ $celula['campo'] }}" value="0">
    <input type="checkbox" name="{{ $celula['campo'] }}" value="1" @checked($celula['efetivo']) aria-label="{{ $celula['rotulo'] }}" class="accent-acento-forte">
@elseif ($modo === 'usuario' && $celula['editavel'] && ! $somenteLeitura)
    <select name="{{ $celula['campo'] }}" aria-label="{{ $celula['rotulo'] }}" class="rounded-pill bg-areia-clara px-2 py-1 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        <option value="padrao" @selected($celula['excecao'] === null)>Padrão ({{ $celula['padrao'] ? 'sim' : 'não' }})</option>
        <option value="liberar" @selected($celula['excecao'] === true)>Liberar</option>
        <option value="remover" @selected($celula['excecao'] === false)>Remover</option>
    </select>
    <span class="block text-base text-texto-secundario">Vale: {{ $celula['efetivo'] ? 'sim' : 'não' }}</span>
@else
    <span @class(['font-medium', 'text-titulo' => $celula['efetivo'], 'text-texto-secundario' => ! $celula['efetivo']])>{{ $celula['efetivo'] ? 'Sim' : 'Não' }}</span>
    @if ($celula['efetivo'] !== null && ! $celula['editavel'] && $modo === 'perfil')
        <span class="block text-base text-texto-suave">mesmo módulo</span>
    @endif
@endif
