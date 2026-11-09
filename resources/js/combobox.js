/**
 * Campo de busca com lista: digita para filtrar, escolhe com o mouse ou com as setas e Enter.
 * O valor escolhido vai para um campo oculto; o texto digitado não vale sem escolha.
 */
const normalizar = (texto) => (texto ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

export default (opcoes = [], valorInicial = '') => ({
    opcoes,
    valor: valorInicial,
    texto: '',
    aberto: false,
    destaque: 0,
    init() {
        this.texto = this.rotuloDe(this.valor);
    },
    rotuloDe(valor) {
        return this.opcoes.find((opcao) => opcao.value === valor)?.label ?? '';
    },
    filtradas() {
        // Com a opção já escolhida e sem alterar o texto, mostra a lista inteira.
        if (this.texto === '' || this.texto === this.rotuloDe(this.valor)) {
            return this.opcoes;
        }

        const busca = normalizar(this.texto);

        return this.opcoes.filter((opcao) => normalizar(opcao.label).includes(busca));
    },
    abrir() {
        this.aberto = true;
        this.destaque = 0;
    },
    escolher(opcao) {
        this.valor = opcao.value;
        this.texto = opcao.label;
        this.aberto = false;
    },
    fechar() {
        this.aberto = false;
        this.texto = this.rotuloDe(this.valor);
    },
    teclar(evento) {
        const lista = this.filtradas();

        if (evento.key === 'ArrowDown') {
            evento.preventDefault();
            this.aberto = true;
            this.destaque = Math.min(this.destaque + 1, Math.max(lista.length - 1, 0));
        } else if (evento.key === 'ArrowUp') {
            evento.preventDefault();
            this.destaque = Math.max(this.destaque - 1, 0);
        } else if (evento.key === 'Enter' && this.aberto && lista[this.destaque]) {
            evento.preventDefault();
            this.escolher(lista[this.destaque]);
        } else if (evento.key === 'Escape') {
            this.fechar();
        }
    },
});
