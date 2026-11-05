{{-- Abas de Configurações › Sistema: listas, equipes e feriados. --}}
<nav class="mb-6 flex flex-wrap gap-2" aria-label="Sistema">
    @foreach (\App\Support\ListasAuxiliares::paraTelaListas() as $chave => $item)
        <a href="{{ route('configuracoes.listas.index', $chave) }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => request()->route('lista') === $chave, 'bg-superficie text-texto hover:bg-acento-suave' => request()->route('lista') !== $chave])>{{ $item['rotulo'] }}</a>
    @endforeach
    <a href="{{ route('configuracoes.equipes') }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => request()->routeIs('configuracoes.equipes'), 'bg-superficie text-texto hover:bg-acento-suave' => ! request()->routeIs('configuracoes.equipes')])>Equipes</a>
    <a href="{{ route('configuracoes.feriados') }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => request()->routeIs('configuracoes.feriados'), 'bg-superficie text-texto hover:bg-acento-suave' => ! request()->routeIs('configuracoes.feriados')])>Feriados</a>
</nav>
