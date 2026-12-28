import { setLanguage } from '@/i18n'
import { createSSRApp, type DefineComponent, h } from 'vue'
import { renderToString } from '@vue/server-renderer'
import { createInertiaApp } from '@inertiajs/vue3'
import createServer from '@inertiajs/vue3/server'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { ZiggyVue } from 'ziggy-js'

const appName = import.meta.env.VITE_APP_NAME || 'Projet Stars'

createServer(page =>
    createInertiaApp({
        page,
        render: renderToString,
        title: title => `${title} - ${appName}`,
        resolve: name =>
            resolvePageComponent(
                `./Pages/${name}.vue`,
                import.meta.glob<DefineComponent>('./Pages/**/*.vue')
            ),
        setup({ App, props, plugin }) {
            const { ziggy } = page.props

            return createSSRApp({
                render: () => {
                    // Set here because a page renders in one go. Between setup and render, another request may come in.
                    setLanguage(page.props.language)

                    return h(App, props)
                }
            })
                .use(plugin)
                .use(
                    ZiggyVue,
                    ziggy && { ...ziggy, location: new URL(ziggy.location) }
                )
        }
    })
)
