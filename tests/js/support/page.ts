import type { PageProps } from '@/types'
import {
    http,
    type HttpRequestConfig,
    type HttpResponse,
    type Page
} from '@inertiajs/core'
import { createInertiaApp } from '@inertiajs/vue3'
import { type App, createApp, type DefineComponent, h, nextTick } from 'vue'
import { ZiggyVue } from 'ziggy-js'
import { setLanguage } from '@/i18n'

type Props = Record<string, unknown>
type Answer = {
    component?: string
    props?: Props
    url?: string
    /** In place of a page. */
    json?: unknown
    status?: number
}

const pages = import.meta.glob<DefineComponent>(
    '../../../resources/js/Pages/**/*.vue',
    { import: 'default' }
)

let app: App | undefined
let current: Page
let answer: (request: HttpRequestConfig) => Answer | Promise<Answer>

/** Every request sent by the page, in order. */
export const requests: HttpRequestConfig[] = []

/** Decides what the server answers. By default, the same page again. */
export const serverAnswers = (next: typeof answer) => {
    answer = next
}

// Only the network is replaced: forms, visits and pages are those of Inertia.
http.setClient({
    async request(request): Promise<HttpResponse> {
        requests.push(request)
        const { component, props, url, json, status } = await answer(request)
        if (json !== undefined || status !== undefined) {
            return {
                status: status ?? 200,
                headers: { 'content-type': 'application/json' },
                data: JSON.stringify(json ?? {})
            }
        }

        current = {
            ...current,
            component: component ?? current.component,
            url: url ?? current.url,
            props: { ...current.props, errors: {}, ...props }
        }

        return {
            status: 200,
            headers: { 'x-inertia': 'true' },
            data: JSON.stringify(current)
        }
    }
})

/** The page that the server gives, until it answers something else. */
export const servePage = (component: string, props: Props = {}, url = '/') => {
    current = {
        component,
        url,
        version: null,
        rescuedProps: [],
        flash: {},
        rememberedState: {},
        props: {
            errors: {},
            auth: { user: null },
            demo: null,
            language: 'en',
            success: null,
            ...props
        } as unknown as Page['props']
    }

    return current as Page<PageProps>
}

export const openPage = async (
    component: string,
    props: Props = {},
    url = '/'
) => {
    closePage()
    window.history.replaceState({}, '', url)
    const page = servePage(component, props, url)
    document.body.innerHTML = '<div id="app"></div>'

    await createInertiaApp({
        page,
        title: title => title,
        resolve: name =>
            pages[`../../../resources/js/Pages/${name}.vue`]() as never,
        setup({ el, App, props, plugin }) {
            setLanguage(props.initialPage.props.language)
            app = createApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue)
            app.mount(el as HTMLElement)
        }
    })
    await settle()
}

export const closePage = () => {
    app?.unmount()
    app = undefined
    requests.length = 0
    answer = () => ({})
    if (typeof document !== 'undefined') document.body.innerHTML = ''
}

/** Mounts one component, without a page around it. */
export const mount = (component: object, props: Props = {}, slot = '') => {
    closePage()
    const root = document.body.appendChild(document.createElement('div'))
    app = createApp({ render: () => h(component, props, () => slot) })
    app.mount(root)

    return root
}

/** Waits for the answers of the server and for Vue to draw them. */
export const settle = async () => {
    for (let i = 0; i < 5; i++) {
        await new Promise(resolve => setTimeout(resolve))
        await nextTick()
    }
}

export const find = <T extends HTMLElement = HTMLElement>(
    selector: string
): T => {
    const element = document.querySelector<T>(selector)
    if (!element) throw new Error(`Nothing matches ${selector}`)
    return element
}

/** A button or a link, found as a visitor would: by its text. */
export const control = (text: string, within: ParentNode = document) => {
    const element = [...within.querySelectorAll<HTMLElement>('button, a')].find(
        ({ textContent }) => textContent?.trim() === text
    )
    if (!element) throw new Error(`No button or link says "${text}"`)
    return element
}

export const click = async (text: string, within?: ParentNode) => {
    control(text, within).click()
    await settle()
}

export const type = async (selector: string, value: string) => {
    const field = find<HTMLInputElement>(selector)
    field.value = value
    field.dispatchEvent(new Event('input', { bubbles: true }))
    await nextTick()
}

export const submit = async (selector = 'main form') => {
    find(selector).dispatchEvent(
        new Event('submit', { bubbles: true, cancelable: true })
    )
    await settle()
}

export const text = () => document.body.textContent ?? ''

export const path = (request?: HttpRequestConfig) =>
    request && new URL(request.url, 'http://localhost').pathname
