/**
 * Aumentar e diminuir a fonte do sistema (tarefa D2), sem limite. Muda o
 * tamanho-base da página; tudo em rem acompanha. Fica salvo no navegador.
 */
export const CHAVE_FONTE = 'holocron.fonte';
export const FONTE_PADRAO = 14;

// Sem mínimo (pedido de 04/11/2026). Só valores positivos: 0 ou negativo quebraria a página.
export function tamanhoValido(valor) {
    const numero = Number(valor);
    return Number.isFinite(numero) && numero > 0 ? numero : FONTE_PADRAO;
}

export function aplicarFonte(tamanho) {
    document.documentElement.style.fontSize = `${tamanho}px`;
}

export default () => ({
    tamanho: tamanhoValido(localStorage.getItem(CHAVE_FONTE)),

    mudar(passo) {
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
