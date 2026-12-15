
import Alpine from 'alpinejs';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';

import './masuk';
import './daftar';
import './admin';

// Inisialisasi Alpine.js
window.Alpine = Alpine;
Alpine.start();

// Daftar seluruh halaman Vue.
const pages = import.meta.glob('./Pages/**/*.vue');


const inertiaPage = document.querySelector('script[data-page="app"]');

if (inertiaPage) {
    createInertiaApp({
        resolve: (name) => {
            const page = pages[`./Pages/${name}.vue`];

            if (!page) {
                throw new Error(`Halaman Vue tidak ditemukan: ${name}`);
            }

            return page();
        },

        setup({ el, App, props, plugin }) {
            createApp({
                render: () => h(App, props),
            })
                .use(plugin)
                .mount(el);
        },

        progress: {
            color: '#0B3C6F',
        },
    });

    router.on('networkError', () => {
        if (!navigator.onLine) {
            window.location.href = '/offline.html';
        }
    });
}
