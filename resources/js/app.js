import Alpine from 'alpinejs';

import './echo';
import buscaGlobal from './busca-global';
import fichaContato from './ficha-contato';
import mascara from './mascaras';
import menuLateral from './menu-lateral';
import seletorContato from './seletor-contato';
import tamanhoFonte from './tamanho-fonte';

window.Alpine = Alpine;

Alpine.plugin(mascara);
Alpine.data('menuLateral', menuLateral);
Alpine.data('buscaGlobal', buscaGlobal);
Alpine.data('tamanhoFonte', tamanhoFonte);
Alpine.data('fichaContato', fichaContato);
Alpine.data('seletorContato', seletorContato);
Alpine.start();
