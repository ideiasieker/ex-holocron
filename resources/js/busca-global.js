/**
 * Busca global da topbar (tarefa D2): consulta a partir do 2º caractere,
 * 300 ms depois da última tecla, sem precisar de Enter.
 */
export default (url) => ({
    termo: '',
    grupos: [],
    aberta: false,
    carregando: false,
    ultimaConsulta: 0,

    async buscar() {
        const termo = this.termo.trim();

        if (termo.length < 2) {
            this.grupos = [];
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
                this.grupos = dados.grupos ?? [];
                this.aberta = true;
            }
        } finally {
            if (consulta === this.ultimaConsulta) {
                this.carregando = false;
            }
        }
    },

    async abrirPrimeiro() {
        if (this.termo.trim().length < 2) {
            return;
        }

        // Se a consulta ainda não chegou (300 ms de espera), faz agora.
        if (this.grupos.length === 0) {
            await this.buscar();
        }

        const primeiro = this.grupos.flatMap((grupo) => grupo.itens ?? [])[0];

        if (primeiro?.url) {
            window.location.href = primeiro.url;
        }
    },

    fechar() {
        this.aberta = false;
    },
});
