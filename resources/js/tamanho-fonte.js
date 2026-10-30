/**
 * Aumentar e diminuir a fonte do sistema (tarefa D2), sem limite. Muda o
 * tamanho-base da página; tudo em rem acompanha. Fica salvo no navegador.
 */
export const CHAVE_FONTE = 'holocron.fonte';
export const FONTE_PADRAO = 16;

export function aplicarFonte(tamanho) {
    document.documentElement.style.fontSize = `${tamanho}px`;
}

export default () => ({
    tamanho: Number(localStorage.getItem(CHAVE_FONTE)) || FONTE_PADRAO,

    mudar(passo) {
        // Sem limite, mas nunca abaixo de 1 px: o navegador não desenha tamanho zero.
        this.tamanho = Math.max(1, this.tamanho + passo);
        this.salvar();
    },

    padrao() {
        this.tamanho = FONTE_PADRAO;
        this.salvar();
    },

    salvar() {
        localStorage.setItem(CHAVE_FONTE, String(this.tamanho));
        aplicarFonte(this.tamanho);
    },
});
