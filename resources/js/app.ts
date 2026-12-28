import '../css/app.css'

import { setLanguage } from '@/i18n'
import { createApp, createSSRApp, type DefineComponent, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { route, ZiggyVue } from 'ziggy-js'

const appName = import.meta.env.VITE_APP_NAME || 'Projet Stars'

createInertiaApp({
    title: title => `${title} - ${appName}`,
    resolve: name =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue')
        ),
    setup({ el, App, props, plugin }) {
        Object.assign(globalThis, {
            Ziggy: props.initialPage.props.ziggy,
            route
        })
        setLanguage(props.initialPage.props.language)
        router.on('success', ({ detail }) =>
            setLanguage(detail.page.props.language)
        )

        // Keep the page that the server has drawn, when it did.
        const create = el.hasChildNodes() ? createSSRApp : createApp

        create({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el)
    },
    progress: {
        color: '#54206a'
    }
})
