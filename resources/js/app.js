import Alpine from 'alpinejs';
import 'trix';

import './echo';
import buscaGlobal from './busca-global';
import envioOneDrive from './envio-onedrive';
import fichaContato from './ficha-contato';
import mascara from './mascaras';
import menuLateral from './menu-lateral';
import participantesAtendimento from './participantes-atendimento';
import quadroTarefas from './quadro-tarefas';
import seletorContato from './seletor-contato';
import campoPartes from './campo-partes';
import seletorEmpresas from './seletor-empresas';
import tamanhoFonte from './tamanho-fonte';
import cofreTotp from './cofre-totp';
import seletorEtiquetas from './seletor-etiquetas';
import registrarLightbox from './lightbox';
import exploradorModelos from './explorador-modelos';
import dataDividida from './data-dividida';
import iniciarTabelasCartoes from './tabelas-cartoes';
import buscaSugestoes from './busca-sugestoes';
import editorEmail from './editor-email';
import combobox from './combobox';

window.Alpine = Alpine;

// Atualiza só a área marcada com data-atualizavel (ou o conteúdo principal), sem recarregar a página.
// Campos de busca e filtros fora dessa área mantêm o foco e o texto digitado. Se falhar, recarrega normalmente.
window.navegarSemRecarregar = async (endereco) => {
    try {
        const resposta = await fetch(endereco, { credentials: 'same-origin' });
        const novaPagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
        const seletor = document.querySelector('[data-atualizavel]') ? '[data-atualizavel]' : 'main';
        const atual = document.querySelector(seletor);
        const nova = novaPagina.querySelector(seletor);

        if (! resposta.ok || ! atual || ! nova) {
            window.location.href = endereco;

            return;
        }

        atual.replaceWith(nova);
        history.pushState({}, '', endereco);
    } catch (erro) {
        window.location.href = endereco;
    }
};

Alpine.plugin(mascara);
Alpine.data('menuLateral', menuLateral);
Alpine.data('buscaGlobal', buscaGlobal);
Alpine.data('tamanhoFonte', tamanhoFonte);
Alpine.data('cofreTotp', cofreTotp);
Alpine.data('seletorEtiquetas', seletorEtiquetas);
Alpine.data('fichaContato', fichaContato);
Alpine.data('seletorContato', seletorContato);
Alpine.data('campoPartes', campoPartes);
Alpine.data('seletorEmpresas', seletorEmpresas);
Alpine.data('participantesAtendimento', participantesAtendimento);
Alpine.data('quadroTarefas', quadroTarefas);
Alpine.data('envioOneDrive', envioOneDrive);
Alpine.data('exploradorModelos', exploradorModelos);
Alpine.data('dataDividida', dataDividida);
Alpine.data('buscaSugestoes', buscaSugestoes);
Alpine.data('editorEmail', editorEmail);
Alpine.data('combobox', combobox);
registrarLightbox(Alpine);
iniciarTabelasCartoes();
Alpine.start();
