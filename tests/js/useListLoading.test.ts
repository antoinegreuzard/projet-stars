import assert from 'node:assert/strict'
import { afterEach, beforeEach, mock, test } from 'node:test'
import { createRenderer, type Ref } from 'vue'

// All that the router needs from the browser. Vue is imported first: it would take this for a real document.
const page = new EventTarget()
Object.assign(globalThis, {
    document: page,
    window: {
        location: { pathname: '/' },
        navigator: { userAgent: '' },
        history: {}
    }
})
const { useListLoading } =
    await import('../../resources/js/composables/useListLoading.ts')

type Visit = { method: string; url: URL; interrupted: boolean }

const visit = (path: string, method = 'get'): Visit => ({
    method,
    url: new URL(path, 'http://localhost'),
    interrupted: false
})
const emit = (name: 'start' | 'finish', visit: Visit) =>
    page.dispatchEvent(
        new CustomEvent(`inertia:${name}`, { detail: { visit } })
    )
const interrupt = (visit: Visit) =>
    emit('finish', { ...visit, interrupted: true })

let loading: Ref<boolean>
let unmount: () => void

beforeEach(() => {
    mock.timers.enable({ apis: ['setTimeout'] })
    // Lifecycle hooks need a mounted component, but this one draws nothing.
    const nothing = () => null
    const { createApp } = createRenderer<object, object>({
        patchProp: nothing,
        insert: nothing,
        remove: nothing,
        createElement: () => ({}),
        createText: () => ({}),
        createComment: () => ({}),
        setText: nothing,
        setElementText: nothing,
        parentNode: nothing,
        nextSibling: nothing
    })
    const app = createApp({
        setup() {
            loading = useListLoading()
            return nothing
        }
    })
    app.mount({})
    unmount = () => app.unmount()
})
afterEach(() => {
    unmount()
    mock.timers.reset()
})

test('a quick answer shows no placeholder', () => {
    const search = visit('/?search=a')
    emit('start', search)
    mock.timers.tick(199)
    emit('finish', search)
    mock.timers.tick(1000)
    assert.equal(loading.value, false)
})

test('a slow answer, or a failure, shows placeholders until it ends', () => {
    const search = visit('/?search=a')
    emit('start', search)
    mock.timers.tick(200)
    assert.equal(loading.value, true)
    emit('finish', search)
    assert.equal(loading.value, false)
})

test('typing again keeps the placeholders until the last answer', () => {
    const first = visit('/?search=a')
    const second = visit('/?search=an')
    emit('start', first)
    mock.timers.tick(200)
    interrupt(first)
    assert.equal(loading.value, true)
    emit('start', second)
    assert.equal(loading.value, true)
    emit('finish', second)
    assert.equal(loading.value, false)
})

test('leaving for another page cancels the placeholders', () => {
    const search = visit('/?search=a')
    emit('start', search)
    mock.timers.tick(100)
    interrupt(search)
    emit('start', visit('/stars/nora-valmont'))
    mock.timers.tick(1000)
    assert.equal(loading.value, false)
})

test('a change sent to the same address shows no placeholder', () => {
    emit('start', visit('/', 'post'))
    mock.timers.tick(1000)
    assert.equal(loading.value, false)
})

test('nothing happens once the page is gone', () => {
    unmount()
    emit('start', visit('/?search=a'))
    mock.timers.tick(1000)
    assert.equal(loading.value, false)
})
