import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

function recoverFromNonInertiaResponse(event) {
    event.preventDefault();
    window.location.reload();
}
router.on('invalid', recoverFromNonInertiaResponse);
router.on('httpException', recoverFromNonInertiaResponse);

createInertiaApp({
    title: (title) => (title ? `${title} · Task Management` : 'Task Management'),
    resolve: (name) =>
        resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#f5a623',
    },
});
