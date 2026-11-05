/**
 * Seletor de etiquetas: um botão abre a lista; clicar numa etiqueta aplica ou
 * retira. As escolhidas ficam como chips, cada um com um X para retirar, e há
 * a opção de retirar todas. Os valores vão para o formulário em campos ocultos.
 * Com salvarAoAlterar, cada mudança envia o formulário na hora.
 */
export default (opcoes, iniciais, salvarAoAlterar = false) => ({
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
        this.salvar();
    },

    retirar(id) {
        this.selecionadas = this.selecionadas.filter((etiqueta) => etiqueta.id !== id);
        this.salvar();
    },

    retirarTodas() {
        this.selecionadas = [];
        this.salvar();
    },

    // Envia a mudança em segundo plano: a página não recarrega; a lista já mostra o novo estado.
    salvar() {
        if (! salvarAoAlterar) {
            return;
        }

        this.$nextTick(() => {
            const formulario = this.$el.closest('form');

            if (! formulario) {
                return;
            }

            fetch(formulario.action, { method: 'POST', body: new FormData(formulario), credentials: 'same-origin' });
        });
    },
});
