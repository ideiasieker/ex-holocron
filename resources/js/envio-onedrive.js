/**
 * Explorador de Arquivos do OneDrive (D58).
 *
 * - Árvore de pastas: abre sob demanda, pedindo as subpastas ao Holocron.
 * - Arrastar e soltar: um item do Holocron sobre uma pasta move (com
 *   confirmação; o servidor recusa mexer na estrutura do escritório).
 *   Arquivos do computador soltos na tela ou numa pasta são enviados.
 * - Envio direto do navegador ao OneDrive (D02: o arquivo não passa pelo
 *   servidor), em partes de 3,2 MB. Mesmo nome sobrescreve, depois de
 *   confirmar; o OneDrive guarda a versão anterior. Nada é apagado.
 *
 * Toda ação termina recarregando a página.
 */
const PARTE = 10 * 320 * 1024;
const TIPO_ITEM = 'application/x-holocron-item';

export default (config) => ({
    enviando: false,
    progresso: 0,
    transferencias: [],
    processando: false,
    avisos: [],

    // Avisos (toasts) de rodapé: somem sozinhos em 5 segundos.
    mostrarAviso(texto) {
        const id = Date.now() + Math.random();
        this.avisos.push({ id, texto });
        setTimeout(() => { this.avisos = this.avisos.filter((a) => a.id !== id); }, 5000);
    },    conflito: null,
    conflitoTodos: false,
    decisaoTodos: null,

    // Upload de pasta: antes de enviar, mostra a árvore que será criada (1.16 da especificação).
    preview: null,

    receberPasta(evento) {
        const arquivos = Array.from(evento.target.files ?? []).filter((arquivo) => arquivo.webkitRelativePath);
        evento.target.value = '';

        this.abrirPrevia(arquivos, config.pasta);
    },

    // Caminho relativo do arquivo dentro da pasta enviada (do seletor ou do arrastar e soltar).
    caminhoDe(arquivo) {
        return arquivo.caminhoRelativo || arquivo.webkitRelativePath || arquivo.name;
    },

    // Lê uma pasta arrastada para a tela, recursivamente, guardando o caminho de cada arquivo.
    async lerEntradas(entrada, prefixo = '') {
        if (entrada.isFile) {
            const arquivo = await new Promise((resolver, rejeitar) => entrada.file(resolver, rejeitar));
            arquivo.caminhoRelativo = prefixo + arquivo.name;
            return [arquivo];
        }

        const leitor = entrada.createReader();
        const filhos = [];
        let lote;

        do {
            lote = await new Promise((resolver, rejeitar) => leitor.readEntries(resolver, rejeitar));
            filhos.push(...lote);
        } while (lote.length > 0);

        const arquivos = [];

        for (const filho of filhos) {
            arquivos.push(...await this.lerEntradas(filho, prefixo + entrada.name + '/'));
        }

        return arquivos;
    },

    // Mostra a árvore antes de enviar. Serve ao seletor de pasta e ao arrastar pasta para a tela.
    abrirPrevia(arquivos, destino) {
        if (arquivos.length === 0) { return; }

        const caminhos = new Set();
        let bytes = 0;

        arquivos.forEach((arquivo) => {
            bytes += arquivo.size;
            const partes = this.caminhoDe(arquivo).split('/');
            for (let i = 1; i < partes.length; i++) { caminhos.add(partes.slice(0, i).join('/')); }
        });

        this.preview = {
            arquivos,
            bytes,
            destino,
            pastas: [...caminhos].sort().map((caminho) => {
                const partes = caminho.split('/');
                return { caminho, nome: partes[partes.length - 1], nivel: partes.length - 1 };
            }),
        };
    },

    cancelarPasta() { this.preview = null; },

    // Cria as pastas em ordem (pai antes do filho) e enfileira cada arquivo na sua pasta.
    async confirmarPasta() {
        const { arquivos, pastas, destino } = this.preview;
        this.preview = null;

        const ids = {};

        try {
            for (const pasta of pastas) {
                const partes = pasta.caminho.split('/');
                const paiCaminho = partes.slice(0, -1).join('/');
                const paiId = paiCaminho === '' ? destino : ids[paiCaminho];
                ids[pasta.caminho] = await this.criarPastaRemota(paiId, pasta.nome);
            }
        } catch (erro) {
            this.mensagem = erro.message;
            return;
        }

        const lista = arquivos.map((arquivo) => {
            const partes = this.caminhoDe(arquivo).split('/');
            return { arquivo, pasta: partes.length > 1 ? ids[partes.slice(0, -1).join('/')] : destino };
        });

        this.enfileirar(lista);
    },

    async criarPastaRemota(paiId, nome) {
        const resposta = await fetch(config.urlNovaPastaJson, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.token },
            body: JSON.stringify({ pasta: paiId, nome, ...config.contexto }),
        });
        const dados = await resposta.json();

        if (! resposta.ok) {
            throw new Error(dados.erro ?? 'Não foi possível criar a pasta "' + nome + '".');
        }

        return dados.id;
    },

    // Modal de conflito: espera a escolha do usuário e devolve a ação.
    decidirConflito(arquivo, sessao) {
        if (this.decisaoTodos) { return Promise.resolve({ acao: this.decisaoTodos }); }

        return new Promise((resolver) => {
            this.conflitoTodos = false;
            this.conflito = { nome: arquivo.name, tamanhoNovo: this.tamanho(arquivo.size), existente: sessao.existente ?? null, resolver };
        });
    },

    resolverConflito(acao) {
        const atual = this.conflito;
        if (! atual) { return; }
        if (this.conflitoTodos) { this.decisaoTodos = acao; }
        this.conflito = null;
        atual.resolver({ acao });
    },

    tamanho(bytes) {
        if (! bytes) { return '—'; }
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    },

    // Nome livre para "Manter ambos": "nome (2).ext", "nome (3).ext"...
    async nomeLivre(pasta, nome) {
        const ponto = nome.lastIndexOf('.');
        const base = ponto > 0 ? nome.slice(0, ponto) : nome;
        const ext = ponto > 0 ? nome.slice(ponto) : '';
        for (let n = 2; n < 50; n++) {
            const candidato = base + ' (' + n + ')' + ext;
            const resposta = await fetch(config.urlSessao, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.token },
                body: JSON.stringify({ pasta, nome: candidato, ...config.contexto }),
            });
            const dados = await resposta.json();
            if (resposta.ok && ! dados.sobrescreve) { return candidato; }
        }
        return nome;
    },    menu: { aberto: false, x: 0, y: 0, item: null },
    ordem: 'nome',

    // Menu de contexto da linha (botão direito).
    abrirMenu(evento, id, pasta) {
        evento.preventDefault();
        this.menu = { aberto: true, x: evento.clientX, y: evento.clientY, item: { id, pasta } };
    },

    // Ordena as linhas da lista; pastas ficam sempre antes dos arquivos.
    ordenar(campo) {
        this.ordem = campo;
        const corpo = this.$el.querySelector('tbody');
        if (! corpo) { return; }
        const linhas = Array.from(corpo.querySelectorAll('tr[data-nome]'));
        const chave = {
            nome: (l) => l.dataset.nome,
            tipo: (l) => l.dataset.tipo,
            tamanho: (l) => Number(l.dataset.tamanho || 0),
            modificado: (l) => l.dataset.modificado,
        }[campo];
        linhas.sort((a, b) => {
            if (a.dataset.pasta !== b.dataset.pasta) { return b.dataset.pasta.localeCompare(a.dataset.pasta); }
            const va = chave(a), vb = chave(b);
            if (typeof va === 'number') { return va - vb; }
            return String(va).localeCompare(String(vb), 'pt-BR', { numeric: true });
        });
        linhas.forEach((l) => corpo.appendChild(l));
    },    arrastandoArquivos: false,
    centralAberta: true,
    mensagem: '',
    alvo: null,
    nos: [],

    // Estados de tela: conexão perdida (aviso) e navegação entre pastas (esqueleto da lista).
    conexaoPerdida: false,
    navegando: false,

    async init() {
        window.addEventListener('offline', () => { this.conexaoPerdida = true; });
        window.addEventListener('online', () => { this.conexaoPerdida = false; });
        this.conexaoPerdida = ! navigator.onLine;
        // Clique em pasta ou caminho: mostra o esqueleto até a próxima página chegar.
        document.addEventListener('click', (evento) => {
            const link = evento.target.closest?.('a[href]');
            if (link && link.closest('.gerenciador-arquivos') && ! link.target && ! evento.defaultPrevented) { this.navegando = true; }
        });

        // Aviso deixado antes do recarregamento da lista (envio concluído).
        try {
            const aviso = sessionStorage.getItem('arquivos.aviso');
            if (aviso) { sessionStorage.removeItem('arquivos.aviso'); this.mostrarAviso(aviso); }
        } catch (e) { /* sem sessionStorage: segue sem aviso */ }
        if (! config.urlPastas || ! config.caminho?.length) {
            return;
        }

        const [base, ...abertos] = config.caminho;
        this.nos = [{ id: base.id, nome: base.nome, nivel: 0, aberto: false, carregando: false, temFilhas: true }];

        // Abre a árvore até a pasta atual.
        for (const pasta of [base, ...abertos]) {
            const no = this.nos.find((n) => n.id === pasta.id);

            if (! no) {
                break;
            }

            await this.abrir(no);
        }
    },

    async alternar(no) {
        if (no.aberto) {
            this.fechar(no);

            return;
        }

        await this.abrir(no);
    },

    async abrir(no) {
        if (no.aberto || no.carregando) {
            return;
        }

        no.carregando = true;

        try {
            const resposta = await fetch(`${config.urlPastas}${config.urlPastas.includes('?') ? '&' : '?'}pasta=${encodeURIComponent(no.id)}`, { headers: { Accept: 'application/json' } });
            const filhas = resposta.ok ? await resposta.json() : [];
            const posicao = this.nos.indexOf(no);

            // O nó saiu da árvore enquanto carregava (a árvore foi reiniciada): não insere nada.
            if (posicao < 0) {
                return;
            }

            // Substitui os filhos que já estiverem na lista, para nunca duplicar a mesma pasta.
            const fim = this.fimDosFilhos(posicao);
            const novas = filhas.map((f) => ({ id: f.id, nome: f.nome, nivel: no.nivel + 1, aberto: false, carregando: false, temFilhas: f.temFilhas }));

            this.nos.splice(posicao + 1, fim - posicao - 1, ...novas);
            no.aberto = true;
            no.temFilhas = filhas.length > 0;
        } finally {
            no.carregando = false;
        }
    },

    fimDosFilhos(posicao) {
        const nivel = this.nos[posicao].nivel;
        let fim = posicao + 1;

        while (fim < this.nos.length && this.nos[fim].nivel > nivel) {
            fim++;
        }

        return fim;
    },

    fechar(no) {
        const posicao = this.nos.indexOf(no);

        if (posicao < 0) {
            return;
        }

        this.nos.splice(posicao + 1, this.fimDosFilhos(posicao) - posicao - 1);
        no.aberto = false;
    },

    urlDaPasta(id) {
        return `${config.urlIndex}${config.urlIndex.includes('?') ? '&' : '?'}pasta=${encodeURIComponent(id)}`;
    },

    // Arrastar um item do Holocron.
    arrastar(evento, id, nome) {
        evento.stopPropagation();
        window.getSelection()?.removeAllRanges();
        evento.dataTransfer.setData(TIPO_ITEM, JSON.stringify({ id, nome }));
        evento.dataTransfer.setData('text/plain', nome);
        evento.dataTransfer.effectAllowed = 'move';

        // A imagem que acompanha o cursor é só este item (e não a seleção de várias linhas da tela).
        const rotulo = document.createElement('div');
        rotulo.textContent = nome;
        rotulo.style.cssText = 'position:fixed;top:-1000px;left:-1000px;max-width:20rem;padding:.375rem .75rem;border-radius:9999px;background:#FFFFFF;color:#2F2F2D;font:14px system-ui,sans-serif;box-shadow:0 1px 4px rgba(0,0,0,.2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
        document.body.appendChild(rotulo);
        evento.dataTransfer.setDragImage(rotulo, 12, 12);
        setTimeout(() => rotulo.remove(), 0);
    },

    sobre(evento, id) {
        if (! config.podeEnviar) {
            return;
        }

        evento.preventDefault();
        this.alvo = id;
    },

    async soltar(evento, pastaId, pastaNome) {
        this.alvo = null;

        if (! config.podeEnviar) {
            return;
        }

        evento.preventDefault();
        evento.stopPropagation();

        const item = evento.dataTransfer.getData(TIPO_ITEM);

        if (item) {
            const { id, nome } = JSON.parse(item);

            if (id === pastaId) {
                return;
            }

            if (window.confirm(`Mover "${nome}" para "${pastaNome}"?`)) {
                const formulario = this.$refs.formMover;
                formulario.querySelector('[name=item]').value = id;
                formulario.querySelector('[name=destino]').value = pastaId;
                formulario.submit();
            }

            return;
        }

        // Pasta arrastada para a tela: lê a árvore e mostra o modal (um item de pasta não é um arquivo).
        // As entradas são lidas agora, porque o navegador descarta os itens depois do evento.
        const entradas = Array.from(evento.dataTransfer.items ?? []).map((item) => item.webkitGetAsEntry?.()).filter(Boolean);

        if (entradas.some((entrada) => entrada.isDirectory)) {
            const arquivos = [];

            for (const entrada of entradas) {
                arquivos.push(...await this.lerEntradas(entrada));
            }

            this.abrirPrevia(arquivos, pastaId);

            return;
        }

        const arquivos = Array.from(evento.dataTransfer.files ?? []);

        if (arquivos.length) {
            await this.enviarLista(arquivos, pastaId);
        }
    },

    // Só mostra a área de soltar quando o que está sendo arrastado são arquivos do computador.
    temArquivos(evento) {
        return Array.from(evento.dataTransfer?.types ?? []).includes('Files');
    },

    async enviar(evento) {        const arquivos = Array.from(evento.target.files ?? []);
        evento.target.value = '';
        await this.enviarLista(arquivos, config.pasta);
    },

    async enviarLista(arquivos, pasta) {
        return this.enfileirar(arquivos.map((arquivo) => ({ arquivo, pasta })));
    },

    // Fila comum a todas as vias de envio: cada item leva o seu destino.
    enfileirar(lista) {
        this.decisaoTodos = null;
        // Central de transferências: uma linha por arquivo; até dois envios ao mesmo tempo.
        this.centralAberta = true;
        const itens = lista.map(({ arquivo, pasta }, indice) => ({ id: `${Date.now()}-${indice}`, nome: arquivo.name, pasta, arquivo, estado: 'aguardando', progresso: 0, mensagem: '', pausado: false, cancelado: false }));
        this.transferencias = [...this.transferencias.filter((t) => t.estado !== 'concluido' && t.estado !== 'cancelado'), ...itens];
        this.processarFila();
    },

    // Pausar e retomar, tentar de novo e cancelar, por item.
    pausar(item) { item.pausado = ! item.pausado; item.estado = item.pausado ? 'pausado' : 'enviando'; },
    cancelar(item) { item.cancelado = true; if (item.estado === 'aguardando' || item.estado === 'pausado' || item.estado === 'erro') { item.estado = 'cancelado'; } },
    // Ao tentar de novo, a barra começa do ponto já enviado (a retomada continua dali).
    tentarDeNovo(item) { item.estado = 'aguardando'; item.mensagem = ''; item.progresso = item.arquivo?.size && item.offset ? Math.round((item.offset / item.arquivo.size) * 100) : 0; this.processarFila(); },

    async processarFila() {
        if (this.processando) { return; }
        this.processando = true;

        const trabalhador = async () => {
            while (true) {
                const item = this.transferencias.find((t) => t.estado === 'aguardando' && ! t.cancelado);
                if (! item) { return; }
                await this.executarItem(item);
            }
        };

        await Promise.all([trabalhador(), trabalhador()]);
        this.processando = false;

        // Atualiza a lista depois de um instante, se nada deu erro, para a central mostrar o resultado.
        if (! this.transferencias.some((t) => t.estado === 'erro')) {
            const concluidos = this.transferencias.filter((t) => t.estado === 'concluido');
            const texto = concluidos.length === 1 ? 'Arquivo “' + concluidos[0].nome + '” carregado.' : concluidos.length + ' arquivos carregados.';
            try { sessionStorage.setItem('arquivos.aviso', texto); } catch (e) { /* sem sessionStorage */ }
            setTimeout(() => window.location.reload(), 1500);        }
    },

    async executarItem(item) {
        item.estado = 'enviando';
        let ok = false;
        try {
            ok = await this.enviarUm(item.arquivo, item.pasta, item);
        } catch (erro) {
            // Falha de rede (fetch sem resposta): o item fica em erro com opção de tentar de novo.
            this.mensagem = 'Conexão interrompida. Tente novamente.';
        }

        if (item.cancelado) { item.estado = 'cancelado'; return; }

        if (! ok) {
            item.estado = 'erro';
            item.mensagem = this.mensagem;
            return;
        }

        item.estado = 'concluido';
        item.progresso = 100;
        item.sessao = null;
        item.sessaoDados = null;
    },

    // Próximo byte que o OneDrive ainda espera nesta sessão. Null quando a sessão já não existe (começa de novo).
    // Falha de rede não é engolida: sobe para o item ir a erro e poder tentar de novo.
    async proximoByte(url) {
        const resposta = await fetch(url, { headers: { Accept: 'application/json' } });

        if (! resposta.ok) { return null; }

        const dados = await resposta.json();
        const intervalo = (dados.nextExpectedRanges ?? [])[0];

        return intervalo ? parseInt(intervalo.split('-')[0], 10) : null;
    },

    async enviarUm(arquivo, pasta, item = null, nomeEnvio = null) {
        this.mensagem = '';
        this.progresso = 0;

        // Retomada: se a tentativa anterior deixou uma sessão aberta, continua do byte que o OneDrive espera.
        let sessao = null;
        let retomadaDe = 0;
        let retomando = false;

        if (item && item.sessaoDados && ! nomeEnvio) {
            retomadaDe = await this.proximoByte(item.sessaoDados.url);
            if (retomadaDe !== null) { sessao = item.sessaoDados; retomando = true; }
        }

        if (sessao === null) {
            const resposta = await fetch(config.urlSessao, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.token },
                body: JSON.stringify({ pasta, nome: nomeEnvio ?? arquivo.name, ...config.contexto }),
            });
            sessao = await resposta.json();

            if (! resposta.ok) {
                this.mensagem = sessao.erro ?? sessao.message ?? 'Não foi possível enviar.';

                return false;
            }

            retomadaDe = 0;
            if (item) { item.sessaoDados = sessao; item.sessao = sessao.url; item.offset = 0; }
        }

        if (sessao.sobrescreve && ! nomeEnvio && ! retomando) {
            const decisao = await this.decidirConflito(arquivo, sessao);

            if (decisao.acao === 'cancelar') {
                if (item) { item.cancelado = true; }
                return false;
            }

            if (decisao.acao === 'ambos') {
                return this.enviarUm(arquivo, pasta, item, await this.nomeLivre(pasta, arquivo.name));
            }
        }

        this.enviando = true;

        try {
            for (let inicio = retomadaDe; inicio < arquivo.size || inicio === 0; inicio += PARTE) {
                // Pausado: espera até retomar. Cancelado: para aqui.
                while (item && item.pausado && ! item.cancelado) { await new Promise((r) => setTimeout(r, 300)); }
                if (item && item.cancelado) { return false; }

                const fim = Math.min(inicio + PARTE, arquivo.size);
                const parte = await fetch(sessao.url, {
                    method: 'PUT',
                    headers: { 'Content-Range': `bytes ${inicio}-${Math.max(fim - 1, 0)}/${arquivo.size}` },
                    body: arquivo.slice(inicio, fim),
                });

                if (! parte.ok && parte.status !== 202) {
                    this.mensagem = `O OneDrive recusou o envio de "${arquivo.name}" (erro ${parte.status}).`;

                    return false;
                }

                this.progresso = arquivo.size ? Math.round((fim / arquivo.size) * 100) : 100;

                if (item) {
                    item.progresso = this.progresso;
                    item.offset = fim;
                }

                if (arquivo.size === 0) {
                    break;
                }
            }
        } finally {
            this.enviando = false;
        }

        await fetch(config.urlConcluido, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.token },
            body: JSON.stringify({ pasta, nome: sessao.nome, sobrescreveu: sessao.sobrescreve, ...config.contexto }),
        });

        return true;
    },
});
