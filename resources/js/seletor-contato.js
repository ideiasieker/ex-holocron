/**
 * Seletor de contato dos formulários: busca a partir do 2º caractere,
 * 300 ms depois da última tecla, ignorando acentos (especificação 8.8).
 */
export default (url, selecionado) => ({
    termo: '',
    resultados: [],
    aberto: false,
    carregando: false,
    selecionado,
    ultimaConsulta: 0,

    async buscar() {
        const termo = this.termo.trim();

        if (termo.length < 2) {
            this.resultados = [];
            this.aberto = false;

            return;
        }

        const consulta = ++this.ultimaConsulta;
        this.carregando = true;

        try {
            const separador = url.includes('?') ? '&' : '?';
            const resposta = await fetch(`${url}${separador}q=${encodeURIComponent(termo)}`, {
                headers: { Accept: 'application/json' },
            });
            const dados = await resposta.json();

            if (consulta === this.ultimaConsulta) {
                this.resultados = dados.resultados ?? [];
                this.aberto = true;
            }
        } finally {
            if (consulta === this.ultimaConsulta) {
                this.carregando = false;
            }
        }
    },

    escolher(contato) {
        this.selecionado = contato;
        this.termo = '';
        this.resultados = [];
        this.aberto = false;
    },

    limpar() {
        this.selecionado = null;
    },
});
