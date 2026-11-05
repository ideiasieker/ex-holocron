import Alpine from 'alpinejs';

import './echo';
import buscaGlobal from './busca-global';
import envioOneDrive from './envio-onedrive';
import fichaContato from './ficha-contato';
import mascara from './mascaras';
import menuLateral from './menu-lateral';
import participantesAtendimento from './participantes-atendimento';
import quadroTarefas from './quadro-tarefas';
import seletorContato from './seletor-contato';
import seletorEmpresas from './seletor-empresas';
import tamanhoFonte from './tamanho-fonte';
import seletorEtiquetas from './seletor-etiquetas';
import registrarLightbox from './lightbox';
import exploradorModelos from './explorador-modelos';
import dataDividida from './data-dividida';
import iniciarTabelasCartoes from './tabelas-cartoes';

window.Alpine = Alpine;

// Troca só o conteúdo principal da página (sem recarregar o menu nem a topbar). Se falhar, recarrega normalmente.
window.navegarSemRecarregar = async (endereco) => {
    try {
        const resposta = await fetch(endereco, { credentials: 'same-origin' });
        const novaPagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
        const atual = document.querySelector('main');
        const nova = novaPagina.querySelector('main');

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
Alpine.data('seletorEtiquetas', seletorEtiquetas);
Alpine.data('fichaContato', fichaContato);
Alpine.data('seletorContato', seletorContato);
Alpine.data('seletorEmpresas', seletorEmpresas);
Alpine.data('participantesAtendimento', participantesAtendimento);
Alpine.data('quadroTarefas', quadroTarefas);
Alpine.data('envioOneDrive', envioOneDrive);
Alpine.data('exploradorModelos', exploradorModelos);
Alpine.data('dataDividida', dataDividida);
registrarLightbox(Alpine);
iniciarTabelasCartoes();
Alpine.start();
