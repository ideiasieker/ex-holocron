/**
 * Aumentar e diminuir a fonte do sistema (tarefa D2), sem limite. Muda o
 * tamanho-base da página; tudo em rem acompanha. Fica salvo no navegador só
 * quando é diferente do padrão do site, que vem sempre do código (FONTE_PADRAO).
 */
export const CHAVE_FONTE = 'holocron.fonte';
export const CHAVE_VERSAO_FONTE = 'holocron.fonte.versao';
// Versão 4: padrão de 14px. Ao mudar, valores salvos antes são descartados.
export const VERSAO_FONTE = '4';
export const FONTE_PADRAO = 14;

// Sem mínimo (pedido de 04/11/2026). Só valores positivos: 0 ou negativo quebraria a página.
export function tamanhoValido(valor) {
    const numero = Number(valor);
    return Number.isFinite(numero) && numero > 0 ? numero : FONTE_PADRAO;
}

// Lê o tamanho salvo. Na mudança de versão, apaga o valor antigo (ex.: 16px) para seguir o padrão atual.
export function tamanhoSalvo() {
    if (localStorage.getItem(CHAVE_VERSAO_FONTE) !== VERSAO_FONTE) {
        localStorage.removeItem(CHAVE_FONTE);
        localStorage.setItem(CHAVE_VERSAO_FONTE, VERSAO_FONTE);
    }

    return tamanhoValido(localStorage.getItem(CHAVE_FONTE));
}

export function aplicarFonte(tamanho) {
    document.documentElement.style.fontSize = `${tamanho}px`;
}

export default () => ({
    tamanho: tamanhoSalvo(),

    mudar(passo) {
        this.tamanho = Math.max(1, this.tamanho + passo);
        this.salvar();
    },

    padrao() {
        this.tamanho = FONTE_PADRAO;
        this.salvar();
    },

    salvar() {
        if (this.tamanho === FONTE_PADRAO) {
            localStorage.removeItem(CHAVE_FONTE);
        } else {
            localStorage.setItem(CHAVE_FONTE, String(this.tamanho));
        }

        aplicarFonte(this.tamanho);
    },
});
