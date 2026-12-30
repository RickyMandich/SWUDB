import './bootstrap';
// Figtree dal nostro server (@fontsource): nessuna richiesta a font esterni (piano 44).
// Importato da JS e non da app.css: così Vite riscrive gli url dei file .woff2.
import '@fontsource/figtree/latin-400.css';
import '@fontsource/figtree/latin-500.css';
import '@fontsource/figtree/latin-600.css';
import '@fontsource/figtree/latin-ext-400.css';
import '@fontsource/figtree/latin-ext-500.css';
import '@fontsource/figtree/latin-ext-600.css';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import proxyPrint from './proxy-print';

Alpine.plugin(collapse);
Alpine.data('proxyPrint', proxyPrint);

window.Alpine = Alpine;

Alpine.start();
