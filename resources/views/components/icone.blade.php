@props(['nome'])

<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($nome)
        @case('trabalho')
            <rect x="3" y="7" width="18" height="13" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18" />
            @break
        @case('documentos')
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" /><path d="M14 3v5h5M9 13h6M9 17h6" />
            @break
        @case('juridico')
            <path d="M12 3v18M6 21h12M5 7h14M5 7l-3 7a3 3 0 0 0 6 0zM19 7l-3 7a3 3 0 0 0 6 0z" />
            @break
        @case('prazos')
            <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />
            @break
        @case('financeiro')
            <rect x="2.5" y="6" width="19" height="12" rx="2" /><circle cx="12" cy="12" r="2.5" /><path d="M6 9.5v5M18 9.5v5" />
            @break
        @case('relatorios')
            <path d="M3 21h18M6 17v-5M11 17V7M16 17v-8M21 17V4" />
            @break
        @case('configuracoes')
            <circle cx="12" cy="12" r="3" /><path d="M12 2v3M12 19v3M4.9 4.9 7 7M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1" />
            @break
        @case('seta')
            <path d="m9 6 6 6-6 6" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('fechar')
            <path d="M6 6l12 12M18 6 6 18" />
            @break
        @case('usuario')
            <circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" />
            @break
        @case('lupa')
            <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
            @break
        @case('mais')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('sino')
            <path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z" /><path d="M10 20a2 2 0 0 0 4 0" />
            @break
        @case('relogio')
            <circle cx="12" cy="13" r="8" /><path d="M12 9v4l2.5 1.5M9 2h6" />
            @break
        @case('agenda')
            <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" />
            @break
        @case('mensagem')
            <path d="M4 5h16v11H8l-4 4z" /><path d="M4 8l8 5 8-5" />
            @break
        @case('pessoa')
            <circle cx="12" cy="8" r="4" /><path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
            @break
        @case('tarefa')
            <rect x="4" y="4" width="16" height="16" rx="2" /><path d="M8 12l3 3 5-6" />
            @break
        @case('publicacao')
            <path d="M4 5h13v14H4zM17 9h3v10a2 2 0 0 1-2 2H6" /><path d="M7 9h6M7 13h6" />
            @break
        @case('contrato')
            <path d="M5 20l1-4 10-10 3 3-10 10z" /><path d="M14 6l3 3" />
            @break
        @case('atendimento')
            <path d="M4 5h16v11h-8l-5 4v-4H4z" />
            @break
        @case('processo')
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
            @break
        @case('inicio')
            <path d="M3 11 12 4l9 7M5 10v10h14V10" />
            @break
    @endswitch
</svg>
