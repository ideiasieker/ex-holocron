/**
 * Lista de empresas de um contato: busca, adiciona sem repetir e remove.
 * A primeira da lista é a principal. A busca é a mesma do seletor de contato.
 */
export default (url, iniciais) => ({
    url,
    empresas: iniciais,
    termo: '',
    resultados: [],
    aberto: false,
    carregando: false,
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
            const separador = this.url.includes('?') ? '&' : '?';
            const resposta = await fetch(`${this.url}${separador}q=${encodeURIComponent(termo)}`, {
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

    adicionar(item) {
        if (! this.empresas.some((empresa) => empresa.id === item.id)) {
            this.empresas.push({ id: item.id, nome: item.nome });
        }

        this.termo = '';
        this.resultados = [];
        this.aberto = false;
    },

    remover(id) {
        this.empresas = this.empresas.filter((empresa) => empresa.id !== id);
    },
});
