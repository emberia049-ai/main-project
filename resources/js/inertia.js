import { createInertiaApp } from '@inertiajs/vue3'
import { createApp, h } from 'vue'

const pages = import.meta.glob('./Pages/**/*.vue')

createInertiaApp({
    resolve: async (name) => {
        const path = `./Pages/${name}.vue`
        const loadPage = pages[path]

        if (!loadPage) {
            throw new Error(`Unknown Inertia page: ${name}`)
        }

        return loadPage()
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
})
