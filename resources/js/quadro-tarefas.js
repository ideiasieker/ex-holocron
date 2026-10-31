/**
 * Quadro de tarefas com arrastar e soltar. Soltar numa coluna envia a mesma
 * ação do botão da ficha e a página recarrega (regra "toda ação recarrega a
 * página"). Quem pode cada movimento é conferido no servidor.
 */
const MOVIMENTOS = {
    'pendente>em_andamento': 'iniciar',
    'pendente>feita': 'feita',
    'em_andamento>feita': 'feita',
    'feita>pendente': 'pendente',
    'feita>concluida': 'concluir',
    'concluida>pendente': 'reabrir',
};

export default (token, voltar) => ({
    arrastando: null,
    sobre: null,
    aviso: '',

    comecar(evento, tarefa) {
        this.arrastando = tarefa;
        this.aviso = '';
        evento.dataTransfer.effectAllowed = 'move';
        evento.dataTransfer.setData('text/plain', tarefa.situacao);
    },

    terminar() {
        this.arrastando = null;
        this.sobre = null;
    },

    soltar(coluna) {
        const tarefa = this.arrastando;
        this.terminar();

        if (! tarefa || tarefa.situacao === coluna) {
            return;
        }

        const acao = MOVIMENTOS[`${tarefa.situacao}>${coluna}`];

        if (! acao) {
            this.aviso = 'Esse movimento não existe. Pendente vai para em andamento ou feita; feita volta a pendente ou é concluída; concluída é reaberta.';

            return;
        }

        const campos = { _token: token, voltar };

        if (acao === 'reabrir') {
            const motivo = window.prompt('Motivo para reabrir a tarefa:');

            if (! motivo || ! motivo.trim()) {
                return;
            }

            campos.motivo = motivo.trim();
        }

        const formulario = document.createElement('form');
        formulario.method = 'POST';
        formulario.action = tarefa.acoes[acao];

        Object.entries(campos).forEach(([nome, valor]) => {
            const campo = document.createElement('input');
            campo.type = 'hidden';
            campo.name = nome;
            campo.value = valor;
            formulario.appendChild(campo);
        });

        document.body.appendChild(formulario);
        formulario.submit();
    },
});
