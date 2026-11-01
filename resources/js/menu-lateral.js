/**
 * Abre e fecha os grupos do menu lateral sem recarregar a página.
 * O estado de cada grupo fica guardado no navegador (localStorage).
 * Grupos com coluna secundária (Relatórios, Configurações) abrem um painel
 * ao lado da sidebar, um de cada vez.
 */
const CHAVE = 'holocron.menu.grupos';

const CHAVE_RECOLHIDO = 'holocron.menu.recolhido';

export default (estadoInicial = {}) => ({
    grupos: { ...estadoInicial, ...lerEstado() },
    coluna: null,
    menuMovel: false,
    // Menu recolhido: só os ícones (no computador). Guardado no navegador.
    recolhido: localStorage.getItem(CHAVE_RECOLHIDO) === '1',

    alternarRecolhido() {
        this.recolhido = !this.recolhido;
        localStorage.setItem(CHAVE_RECOLHIDO, this.recolhido ? '1' : '0');
    },

    aberto(chave) {
        return Boolean(this.grupos[chave]);
    },

    alternar(chave) {
        this.grupos[chave] = !this.aberto(chave);
        localStorage.setItem(CHAVE, JSON.stringify(this.grupos));
    },

    alternarColuna(chave) {
        this.coluna = this.coluna === chave ? null : chave;
    },

    fecharColuna() {
        this.coluna = null;
    },
});

function lerEstado() {
    try {
        return JSON.parse(localStorage.getItem(CHAVE)) ?? {};
    } catch {
        return {};
    }
}
