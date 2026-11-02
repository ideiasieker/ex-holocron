/**
 * Busca global da topbar: sugestões a partir do 2º caractere, 300 ms depois
 * da última tecla. Cada sugestão aparece como "Tipo - Título - Cliente".
 * Enter abre a tela de resultados com o termo pesquisado.
 */
export default (url, urlResultados) => ({
    termo: '',
    itens: [],
    aberta: false,
    carregando: false,
    ultimaConsulta: 0,

    async buscar() {
        const termo = this.termo.trim();

        if (termo.length < 2) {
            this.itens = [];
            this.aberta = false;

            return;
        }

        const consulta = ++this.ultimaConsulta;
        this.carregando = true;

        try {
            const resposta = await fetch(`${url}?q=${encodeURIComponent(termo)}`, {
                headers: { Accept: 'application/json' },
            });
            const dados = await resposta.json();

            // Ignora respostas atrasadas de buscas anteriores.
            if (consulta === this.ultimaConsulta) {
                this.itens = dados.itens ?? [];
                this.aberta = true;
            }
        } finally {
            if (consulta === this.ultimaConsulta) {
                this.carregando = false;
            }
        }
    },

    verTodos() {
        const termo = this.termo.trim();

        if (termo.length < 2) {
            return;
        }

        window.location.href = `${urlResultados}?q=${encodeURIComponent(termo)}`;
    },

    fechar() {
        this.aberta = false;
    },
});
