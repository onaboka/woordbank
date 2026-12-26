import '@fontsource-variable/onest';
import '@fontsource-variable/unbounded';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h, type DefineComponent } from 'vue';

const pages = import.meta.glob<{ default: DefineComponent }>('./pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} | Woordbank` : 'Woordbank'),
    resolve: async (name) => (await pages[`./pages/${name}.vue`]()).default,
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el!);
    },
    progress: { color: 'var(--color-link)' },
});
