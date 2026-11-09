@props(['nome', 'pequeno' => false])

<svg {{ $attributes->merge(['class' => ($pequeno ? 'size-4 shrink-0' : 'size-5 shrink-0').' icone'.(str_contains((string) $attributes->get('class'), 'text-') ? '' : ' text-texto')]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
        @case('cofre')
            <rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v2" />
            @break
        @case('copiar')
            <rect x="9" y="9" width="11" height="11" rx="2" /><path d="M5 15V6a2 2 0 0 1 2-2h9" />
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
        @case('pasta')
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
            @break
        @case('procuracao')
            <path d="M6 3h9l4 4v14H6z" /><path d="M9 12h7M9 16h5" /><circle cx="9" cy="9" r="1" />
            @break
        @case('modelo')
            <rect x="4" y="4" width="16" height="16" rx="2" /><path d="M8 9h8M8 13h8M8 17h5" />
            @break
        @case('peca')
            <path d="M4 20 15 9M14 5l5 5-2 2-5-5zM3 21l1-3" />
            @break
        @case('jurisprudencia')
            <circle cx="11" cy="11" r="6" /><path d="m20 20-4.5-4.5" />
            @break
        @case('ia')
            <rect x="6" y="6" width="12" height="12" rx="2" /><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4" />
            @break
        @case('caso')
            <path d="M4 6h16v12H4z" /><path d="M9 6V4h6v2M4 11h16" />
            @break
        @case('caixa')
            <path d="M3 9h18v11H3zM3 9l3-5h12l3 5" /><path d="M9 13h6" />
            @break
        @case('honorario')
            <circle cx="12" cy="12" r="9" /><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.8 0-3 .9-3 2.2 0 3 6 1.6 6 4.6 0 1.3-1.3 2.2-3 2.2-1.6 0-2.7-.6-3.2-1.6M12 6v2M12 16v2" />
            @break
        @case('lancamento')
            <path d="M7 4h10v16l-2-1.5L13 20l-2-1.5L9 20l-2-1.5z" /><path d="M10 9h4M10 13h4" />
            @break
        @case('grafico')
            <path d="M4 20V4M4 20h16" /><path d="M8 16v-4M12 16V8M16 16v-6" />
            @break
        @case('chave')
            <circle cx="8" cy="15" r="4" /><path d="m11 12 9-9M17 6l3 3M14 9l2 2" />
            @break
        @case('engrenagem')
            <circle cx="12" cy="12" r="3" /><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1" />
            @break
        @case('wifi')
            <path d="M2 8.8a15 15 0 0 1 20 0" /><path d="M5 12.5a10 10 0 0 1 14 0" /><path d="M8.5 16.1a5 5 0 0 1 7 0" /><circle cx="12" cy="19.5" r="1" fill="currentColor" />
            @break
        @case('csv')
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" /><path d="M14 3v5h5" /><text x="12" y="17" font-size="5.5" fill="currentColor" stroke="none" text-anchor="middle" font-family="sans-serif" font-weight="700">CSV</text>
            @break
        @case('conexao')
            <path d="M9 7V3M15 7V3M7 7h10v4a5 5 0 0 1-10 0zM12 16v5" />
            @break
        @case('nuvem')
            <path d="M7 18a4 4 0 0 1-.6-7.96A6 6 0 0 1 18 11a3.5 3.5 0 0 1 0 7z" />
            @break
        @case('conta')
            <circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" />
            @break
        @case('whatsapp')
            <path d="M4 20l1.4-4A8 8 0 1 1 8 18.6z" />
            @break
        @case('fluxo')
            <circle cx="6" cy="6" r="2" /><circle cx="18" cy="18" r="2" /><path d="M8 6h6a4 4 0 0 1 4 4v6" />
            @break
        @case('aparencia')
            <circle cx="12" cy="12" r="9" /><path d="M12 3a9 9 0 0 0 0 18c1.5 0 2-1 2-2s-.5-2 1-2h2a3 3 0 0 0 3-3A9 9 0 0 0 12 3z" />
            @break
        @case('importacao')
            <path d="M12 3v12M7 10l5 5 5-5M5 21h14" />
            @break
        @case('area')
            <rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" />
            @break
        @case('tratamento')
            <path d="M4 5h16v11H9l-5 4z" />
            @break
        @case('qualificacao')
            <circle cx="12" cy="9" r="6" /><path d="M9 14.5 8 21l4-2 4 2-1-6.5" />
            @break
        @case('etiqueta')
            <path d="M3 12V4h8l10 10-8 8z" /><circle cx="7.5" cy="8.5" r="1.5" />
            @break
        @case('equipe')
            <circle cx="9" cy="8" r="3" /><circle cx="17" cy="9" r="2.5" /><path d="M3 20a6 6 0 0 1 12 0M15 20a4 4 0 0 1 6 0" />
            @break
        @case('etiqueta')
            <path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z" /><circle cx="7.5" cy="7.5" r="1.5" />
            @break
        @case('calendario')
            <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" />
            @break
        @case('resposta')
            <path d="M9 14 4 9l5-5" /><path d="M4 9h11a5 5 0 0 1 5 5v5" />
            @break
        @case('planilha')
            <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M3 15h18M9 4v16M15 4v16" />
            @break
        @case('pdf')
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" /><path d="M14 3v6h6" /><path d="M8 17h2a1.5 1.5 0 0 0 0-3H8v3M14 14h1.5a1.5 1.5 0 0 1 0 3H14z" />
            @break
        @case('documento')
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" /><path d="M14 3v6h6M8 13h8M8 17h8" />
            @break
        @case('imprimir')
            <path d="M6 9V3h12v6" /><rect x="3" y="9" width="18" height="8" rx="2" /><path d="M6 14h12v7H6z" />
            @break
        @case('editar')
            <path d="M4 20h4L19 9l-4-4L4 16z" /><path d="M13.5 6.5l4 4" />
            @break
        @case('excluir')
            <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
            @break
        @case('salvar')
            <path d="M5 4h11l3 3v13H5z" /><path d="M8 4v5h8V4M8 20v-6h8v6" />
            @break
        @case('cancelar')
            <path d="M6 6l12 12M18 6L6 18" />
            @break
        @case('lixeira')
            <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
            @break
        @case('voltar')
            <path d="M15 5l-7 7 7 7" />
            @break
        @case('filtrar')
            <path d="M4 5h16l-6 8v6l-4 2v-8z" />
            @break
        @case('enviar')
            <path d="M22 2L11 13" /><path d="M22 2l-7 20-4-9-9-4z" />
            @break
        @case('ver')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" />
            @break
        @case('baixar')
            <path d="M12 4v12M7 11l5 5 5-5M5 20h14" />
            @break
        @case('arquivar')
            <rect x="3" y="4" width="18" height="5" rx="1" /><path d="M5 9v10h14V9M10 13h4" />
            @break
        @case('aprovar')
            <path d="M5 12.5l4.5 4.5L19 7.5" />
            @break
        @case('recusar')
            <circle cx="12" cy="12" r="9" /><path d="M9 9l6 6M15 9l-6 6" />
            @break
        @case('vincular')
            <path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1" /><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" />
            @break
        @case('pagar')
            <rect x="2" y="6" width="20" height="13" rx="2" /><path d="M2 10h20M6 15h4" />
            @break
        @case('sair')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
            @break
        @case('video')
            <rect x="2" y="6" width="14" height="12" rx="2" /><path d="M16 10l6-3v10l-6-3" />
            @break
        @case('liberar')
            <rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0" />
            @break
        @case('whatsapp-marca')
            <path fill="currentColor" stroke="none" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
            @break
        {{-- Editor de e-mail (disparos): formatação, alinhamento, tabela, link e imagem. --}}
        @case('ed-negrito')
            <path d="M7 4h6a4 4 0 0 1 0 8H7zM7 12h7a4 4 0 0 1 0 8H7z" />
            @break
        @case('ed-italico')
            <path d="M14 4h6M4 20h6M15 4 9 20" />
            @break
        @case('ed-sublinhado')
            <path d="M7 4v7a5 5 0 0 0 10 0V4M5 21h14" />
            @break
        @case('ed-riscado')
            <path d="M16 6.5C15.5 5 14 4 12 4c-2.5 0-4 1.3-4 3 0 4 8 2.5 8 7 0 1.7-1.5 3-4 3-2.5 0-4.5-1.2-5-3M4 12h16" />
            @break
        @case('ed-titulo')
            <path d="M5 5v14M19 5v14M5 12h14" />
            @break
        @case('ed-titulo-1')
            <path d="M4 6v12M12 6v12M4 12h8M16 9l2-1v10" />
            @break
        @case('ed-titulo-2')
            <path d="M4 6v12M12 6v12M4 12h8M15 9.5a2 2 0 1 1 3.4 1.4L15 16h4" />
            @break
        @case('ed-titulo-3')
            <path d="M4 6v12M12 6v12M4 12h8M15 9.5a2 2 0 1 1 3 1.7 2 2 0 0 1-3 1.8 2 2 0 0 1 3 1.7 2 2 0 0 1-3.2 1.3" />
            @break
        @case('ed-lista')
            <path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01" />
            @break
        @case('ed-numerada')
            <path d="M10 6h11M10 12h11M10 18h11M4 4v4M3 8h2M3 14.5a1.5 1.5 0 0 1 3 0c0 1-3 2-3 3.5h3M3 19.5h2" />
            @break
        @case('ed-esquerda')
            <path d="M3 6h18M3 10h12M3 14h18M3 18h12" />
            @break
        @case('ed-centro')
            <path d="M3 6h18M6 10h12M3 14h18M6 18h12" />
            @break
        @case('ed-direita')
            <path d="M3 6h18M9 10h12M3 14h18M9 18h12" />
            @break
        @case('ed-justificado')
            <path d="M3 6h18M3 10h18M3 14h18M3 18h18" />
            @break
        @case('ed-separador')
            <path d="M3 12h18M7 8l-3 4 3 4M17 8l3 4-3 4" />
            @break
        @case('ed-cor')
            <path d="M12 3 5.5 14.5a6.5 6.5 0 0 0 13 0zM9 15h6" />
            @break
        @case('ed-tamanho')
            <path d="M4 19 9 5l5 14M6.5 14h5M16 11h5M18.5 11v8" />
            @break
        @case('ed-tabela')
            <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M3 15h18M9 4v16M15 4v16" />
            @break
        @case('ed-linha')
            <path d="M3 9h18M3 15h18M12 4v16" />
            @break
        @case('ed-coluna')
            <path d="M9 3v18M15 3v18M4 3h16" />
            @break
        @case('ed-apagar-tabela')
            <rect x="3" y="4" width="18" height="16" rx="2" /><path d="M3 10h18M9 4v16M15 4v16M9 14l6 6M15 14l-6 6" />
            @break
        @case('ed-link')
            <path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1" />
            @break
        @case('ed-imagem')
            <rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="10" r="2" /><path d="M21 16l-5-5-8 9" />
            @break
        @case('ed-visualizar')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" />
            @break
        @case('ed-desfazer')
            <path d="M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3" />
            @break
        @case('ed-refazer')
            <path d="m15 14 5-5-5-5M20 9H10a6 6 0 0 0 0 12h3" />
            @break
    @endswitch
</svg>
