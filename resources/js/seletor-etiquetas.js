/**
 * Seletor de etiquetas: um botão abre a lista; clicar numa etiqueta aplica ou
 * retira. As escolhidas ficam como chips, cada um com um X para retirar, e há
 * a opção de retirar todas. Os valores vão para o formulário em campos ocultos.
 */
export default (opcoes, iniciais) => ({
    opcoes,
    selecionadas: [...iniciais],
    aberto: false,

    marcada(id) {
        return this.selecionadas.some((etiqueta) => etiqueta.id === id);
    },

    alternar(etiqueta) {
        if (this.marcada(etiqueta.id)) {
            this.retirar(etiqueta.id);

            return;
        }

        this.selecionadas.push(etiqueta);
    },

    retirar(id) {
        this.selecionadas = this.selecionadas.filter((etiqueta) => etiqueta.id !== id);
    },

    retirarTodas() {
        this.selecionadas = [];
    },
});
