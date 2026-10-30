import Alpine from 'alpinejs';

import './echo';
import menuLateral from './menu-lateral';

window.Alpine = Alpine;

Alpine.data('menuLateral', menuLateral);
Alpine.start();
