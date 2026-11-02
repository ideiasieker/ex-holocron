/**
 * Aumentar e diminuir a fonte do sistema (tarefa D2), sem limite. Muda o
 * tamanho-base da página; tudo em rem acompanha. Fica salvo no navegador.
 */
export const CHAVE_FONTE = 'holocron.fonte';
export const FONTE_PADRAO = 16;
// Regra da interface: nenhum texto abaixo de 16px. Só é possível aumentar.
export const FONTE_MINIMA = 16;

export function aplicarFonte(tamanho) {
    document.documentElement.style.fontSize = `${Math.max(FONTE_MINIMA, tamanho)}px`;
}

export default () => ({
    tamanho: Math.max(FONTE_MINIMA, Number(localStorage.getItem(CHAVE_FONTE)) || FONTE_PADRAO),

    mudar(passo) {
        this.tamanho = Math.max(FONTE_MINIMA, this.tamanho + passo);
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
