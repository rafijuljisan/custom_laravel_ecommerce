import { createApp } from 'vue';
import axios from 'axios';
import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';
import Aura from '@primeuix/themes/aura';
import { definePreset } from '@primeuix/themes';
import 'primeicons/primeicons.css';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';

/**
 * Follow the admin "store_theme" colour chosen in Settings.
 * The layout defines --color-primary-{50,100,200,500,600,700,800}; the missing
 * shades are mapped to their nearest neighbour so PrimeVue gets a full scale.
 */
const AdminPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50:  'var(--color-primary-50)',
            100: 'var(--color-primary-100)',
            200: 'var(--color-primary-200)',
            300: 'var(--color-primary-200)',
            400: 'var(--color-primary-500)',
            500: 'var(--color-primary-500)',
            600: 'var(--color-primary-600)',
            700: 'var(--color-primary-700)',
            800: 'var(--color-primary-800)',
            900: 'var(--color-primary-800)',
            950: 'var(--color-primary-800)',
        },
        colorScheme: {
            light: {
                // Tailwind "gray" so tables match the rest of the admin
                surface: {
                    0:   '#ffffff',
                    50:  '#f9fafb',
                    100: '#f3f4f6',
                    200: '#e5e7eb',
                    300: '#d1d5db',
                    400: '#9ca3af',
                    500: '#6b7280',
                    600: '#4b5563',
                    700: '#374151',
                    800: '#1f2937',
                    900: '#111827',
                    950: '#030712',
                },
            },
        },
    },
});

/**
 * Register every Vue island here. A Blade page mounts one with:
 *   <div data-vue-island="name" data-props="{{ json_encode($props) }}"></div>
 */
const islands = {
    'products-table': () => import('./admin/pages/ProductsTable.vue'),
    'product-form': () => import('./admin/pages/ProductForm.vue'),
};

document.querySelectorAll('[data-vue-island]').forEach(async (el) => {
    const name = el.dataset.vueIsland;
    const loader = islands[name];

    if (! loader) {
        console.error(`[admin] Unknown Vue island: "${name}"`);
        return;
    }

    let props = {};
    try {
        props = JSON.parse(el.dataset.props || '{}');
    } catch (e) {
        console.error(`[admin] Invalid data-props JSON for island "${name}"`, e);
        return;
    }

    const { default: Component } = await loader();

    createApp(Component, props)
        .use(PrimeVue, {
            theme: {
                preset: AdminPreset,
                options: {
                    // Admin is light-only; this class is never applied.
                    darkModeSelector: '.vue-dark-mode-disabled',
                },
            },
        })
        .use(ToastService)
        .use(ConfirmationService)
        .mount(el);
});
