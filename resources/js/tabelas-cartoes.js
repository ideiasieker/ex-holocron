/**
 * Tabelas no celular viram cartões (ver app.css, classe `lista-cartoes`).
 * Copia o título de cada coluna para o atributo `data-rotulo` de cada célula,
 * que o CSS mostra acima do valor. Observa o documento inteiro, então também
 * pega tabelas desenhadas depois pelo Alpine.js.
 */
const CLASSE_TABELA = 'lista-cartoes';

function rotulosDoCabecalho(tabela) {
    return Array.from(tabela.querySelectorAll('thead th')).map((th) => th.textContent.replace(/\s+/g, ' ').trim());
}

function preencherRotulos(tabela) {
    const rotulos = rotulosDoCabecalho(tabela);

    tabela.querySelectorAll('tbody tr').forEach((linha) => {
        const celulas = Array.from(linha.children).filter((celula) => celula.tagName === 'TD');
        const linhaDeAviso = celulas.length === 1 && celulas[0].hasAttribute('colspan');

        celulas.forEach((celula, indice) => {
            if (linhaDeAviso) {
                celula.removeAttribute('data-rotulo');
                return;
            }

            const rotulo = rotulos[indice] ?? '';

            if (celula.dataset.rotulo !== rotulo) {
                celula.dataset.rotulo = rotulo;
            }
        });
    });
}

function atualizarTodas(raiz = document) {
    const tabelas = raiz.querySelectorAll?.(`table.${CLASSE_TABELA}`) ?? [];
    tabelas.forEach(preencherRotulos);
}

export default function iniciarTabelasCartoes() {
    atualizarTodas();

    new MutationObserver((mutacoes) => {
        mutacoes.forEach((mutacao) => {
            mutacao.addedNodes.forEach((no) => {
                if (no.nodeType !== Node.ELEMENT_NODE) {
                    return;
                }

                if (no.matches?.(`table.${CLASSE_TABELA}`)) {
                    preencherRotulos(no);
                }

                atualizarTodas(no);
            });
        });
    }).observe(document.body, { childList: true, subtree: true });
}
