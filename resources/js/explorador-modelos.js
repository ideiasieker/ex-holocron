/**
 * Explorador da pasta de modelos: navega entre pastas sem recarregar a página.
 * A pilha guarda o caminho até a pasta atual; o breadcrumb volta a qualquer nível.
 */
export default (urlItens, pastaRaiz, nomeRaiz) => ({
    pilha: [{ id: pastaRaiz, nome: nomeRaiz }],
    itens: [],
    carregando: false,
    erro: null,

    get atual() {
        return this.pilha[this.pilha.length - 1];
    },

    async carregar() {
        this.carregando = true;
        this.erro = null;

        try {
            const resposta = await fetch(`${urlItens}?pasta=${encodeURIComponent(this.atual.id)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const dados = await resposta.json();

            if (! resposta.ok) {
                this.erro = dados.erro ?? 'Não foi possível abrir esta pasta.';
                this.itens = [];

                return;
            }

            this.itens = dados;
        } catch (falha) {
            this.erro = 'Falha de conexão ao abrir a pasta.';
        } finally {
            this.carregando = false;
        }
    },

    entrar(pasta) {
        this.pilha.push({ id: pasta.id, nome: pasta.nome });
        this.carregar();
    },

    irPara(indice) {
        this.pilha = this.pilha.slice(0, indice + 1);
        this.carregar();
    },

    tamanho(bytes) {
        if (bytes === null || bytes === undefined) {
            return '—';
        }

        if (bytes < 1024) {
            return `${bytes} B`;
        }

        if (bytes < 1024 * 1024) {
            return `${(bytes / 1024).toFixed(0)} KB`;
        }

        return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    },

    data(iso) {
        if (! iso) {
            return '—';
        }

        return new Date(iso).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
    },
});
