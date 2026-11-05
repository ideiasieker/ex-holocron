/**
 * Lightbox dos formulários de criação (evento, tarefa, audiência, prazo).
 *
 * Um link com data-lightbox, ou uma linha da agenda com data-agenda-slot, abre o
 * formulário numa janela sobre a página, em modo embed. Quando o formulário é
 * salvo, o navegador vai para outra página: a janela fecha e a página de trás
 * recarrega. Se só houver erro de validação, a janela continua aberta.
 */
export default function registrarLightbox(Alpine) {
    Alpine.store('lightbox', {
        url: null,
        caminho: null,

        abrir(endereco) {
            const destino = new URL(endereco, window.location.origin);
            destino.searchParams.set('embed', '1');
            this.caminho = destino.pathname;
            this.url = destino.toString();
        },

        fechar(recarregar = false) {
            this.url = null;
            this.caminho = null;
            document.querySelector('[data-barra-janela-destino]')?.replaceChildren();

            if (recarregar) {
                window.location.reload();
            }
        },

        // Itens marcados com data-barra-janela, na página dentro da janela, vão para a barra do cabeçalho.
        // Formulários levados para a barra enviam para a própria janela, não para a página de trás.
        montarBarra(quadro) {
            const destino = document.querySelector('[data-barra-janela-destino]');

            if (! destino) {
                return;
            }

            destino.replaceChildren();

            try {
                const origem = quadro.contentDocument?.querySelector('[data-barra-janela]');

                if (origem) {
                    destino.append(...origem.children);
                    destino.querySelectorAll('form').forEach((formulario) => (formulario.target = 'janela-formulario'));
                }
            } catch (erro) {
                // Página ainda carregando ou de outra origem: a barra fica vazia.
            }
        },

        aoCarregar(quadro) {
            this.montarBarra(quadro);

            try {
                const localAtual = quadro.contentWindow.location;

                // Saiu do modo embed (ação salva ou concluída): fecha e atualiza a página de trás.
                // Navegar entre telas embed (ex.: ficha → editar) mantém a janela aberta.
                if (! new URLSearchParams(localAtual.search).has('embed')) {
                    this.fechar(true);
                }
            } catch (erro) {
                // Ainda carregando: tenta de novo no próximo carregamento.
            }
        },
    });

    document.addEventListener('click', (evento) => {
        if (evento.defaultPrevented || evento.metaKey || evento.ctrlKey || evento.shiftKey) {
            return;
        }

        const alvo = evento.target;

        if (! (alvo instanceof Element)) {
            return;
        }

        // Dentro da janela (modo embed), os links ficam na janela: seguem com embed=1.
        if (new URLSearchParams(window.location.search).has('embed') && window.frameElement) {
            const linkInterno = alvo.closest('a[href]');

            if (linkInterno && linkInterno.origin === window.location.origin && linkInterno.target !== '_blank') {
                evento.preventDefault();

                const destino = new URL(linkInterno.href);
                destino.searchParams.set('embed', '1');
                window.location.href = destino.toString();
            }

            return;
        }

        const linhaDaAgenda = alvo.closest('[data-agenda-slot]');

        if (linhaDaAgenda && ! alvo.closest('a, button, input, select, textarea, label')) {
            evento.preventDefault();
            Alpine.store('lightbox').abrir(linhaDaAgenda.dataset.agendaSlot);

            return;
        }

        const link = alvo.closest('a[data-lightbox]');

        if (link) {
            evento.preventDefault();
            Alpine.store('lightbox').abrir(link.href);
        }
    });
}
