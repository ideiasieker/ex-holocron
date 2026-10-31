import seletorContato from './seletor-contato';

/**
 * Contatos do atendimento: vários, com um principal para comunicações
 * (núcleo D-78). Usa a mesma busca do seletor de contato.
 */
export default (url, contatos, principal) => ({
    ...seletorContato(url, null),
    contatos,
    principal,

    escolher(contato) {
        if (! this.contatos.some((item) => item.id === contato.id)) {
            this.contatos.push({ id: contato.id, nome: contato.nome });
        }

        if (this.principal === null || ! this.contatos.some((item) => item.id === this.principal)) {
            this.principal = contato.id;
        }

        this.termo = '';
        this.resultados = [];
        this.aberto = false;
    },

    remover(id) {
        this.contatos = this.contatos.filter((item) => item.id !== id);

        if (this.principal === id) {
            this.principal = this.contatos[0]?.id ?? null;
        }
    },
});
