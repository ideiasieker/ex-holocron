/**
 * Lista de partes do cadastro de processo: uma linha por pessoa.
 * Cada linha é um combobox: mostra sugestões de contatos enquanto se digita
 * e aceita texto livre. Texto sem contato escolhido vira contato novo ao salvar.
 */
export default (url, iniciais) => ({
    linhas: (iniciais.length ? iniciais : [{ id: null, nome: '' }]).map((contato) => novaLinha(contato)),
    ultimaConsulta: 0,

    adicionar() {
        this.linhas.push(novaLinha(null));
    },

    remover(indice) {
        this.linhas.splice(indice, 1);

        if (this.linhas.length === 0) {
            this.adicionar();
        }
    },

    digitar(linha) {
        linha.id = null;
        this.buscar(linha);
    },

    async buscar(linha) {
        const termo = linha.termo.trim();

        if (termo.length < 2) {
            linha.resultados = [];
            linha.aberto = false;

            return;
        }

        const consulta = ++this.ultimaConsulta;
        linha.carregando = true;

        try {
            const separador = url.includes('?') ? '&' : '?';
            const resposta = await fetch(`${url}${separador}q=${encodeURIComponent(termo)}`, {
                headers: { Accept: 'application/json' },
            });
            const dados = await resposta.json();

            if (consulta === this.ultimaConsulta) {
                linha.resultados = dados.resultados ?? [];
                linha.aberto = true;
            }
        } finally {
            if (consulta === this.ultimaConsulta) {
                linha.carregando = false;
            }
        }
    },

    escolher(linha, contato) {
        linha.id = contato.id;
        linha.termo = contato.nome;
        linha.resultados = [];
        linha.aberto = false;
    },
});

function novaLinha(contato) {
    return {
        id: contato?.id ?? null,
        termo: contato?.nome ?? '',
        resultados: [],
        aberto: false,
        carregando: false,
    };
}
