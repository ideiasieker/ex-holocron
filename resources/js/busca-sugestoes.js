/**
 * Busca com sugestões: digitar consulta o endereço do módulo e mostra os valores abaixo do campo.
 * Escolher um valor preenche a busca e envia o formulário. Enter envia com o texto digitado.
 */
export default (endereco, valorInicial = '') => ({
    termo: valorInicial,
    sugestoes: [],
    aberto: false,
    timer: null,

    buscar() {
        clearTimeout(this.timer);
        const texto = this.termo.trim();

        if (texto.length < 2) {
            this.sugestoes = [];
            this.aberto = false;

            return;
        }

        this.timer = setTimeout(async () => {
            const resposta = await fetch(`${endereco}?q=${encodeURIComponent(texto)}`, { credentials: 'same-origin' });
            const dados = await resposta.json();
            this.sugestoes = dados.resultados;
            this.aberto = this.sugestoes.length > 0;
        }, 250);
    },

    escolher(sugestao) {
        this.termo = sugestao.nome;
        this.aberto = false;
        this.$nextTick(() => this.$el.closest('form')?.submit());
    },
});
