import Alpine from 'alpinejs';

import './echo';
import buscaGlobal from './busca-global';
import menuLateral from './menu-lateral';
import tamanhoFonte from './tamanho-fonte';

window.Alpine = Alpine;

Alpine.data('menuLateral', menuLateral);
Alpine.data('buscaGlobal', buscaGlobal);
Alpine.data('tamanhoFonte', tamanhoFonte);
Alpine.start();
