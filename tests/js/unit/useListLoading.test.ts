import { useListLoading } from '@/composables/useListLoading'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import type { Ref } from 'vue'
import { closePage, mount } from '../support/page'

type Visit = { method: string; url: URL; interrupted: boolean }

const visit = (path: string, method = 'get'): Visit => ({
    method,
    url: new URL(path, 'http://localhost'),
    interrupted: false
})
const emit = (name: 'start' | 'finish', visit: Visit) =>
    document.dispatchEvent(
        new CustomEvent(`inertia:${name}`, { detail: { visit } })
    )
const interrupt = (visit: Visit) =>
    emit('finish', { ...visit, interrupted: true })

let loading: Ref<boolean>

beforeEach(() => {
    vi.useFakeTimers()
    mount({
        setup() {
            loading = useListLoading()
            return () => null
        }
    })
})
afterEach(() => {
    vi.useRealTimers()
})

test('a quick answer shows no placeholder', () => {
    const search = visit('/?search=a')
    emit('start', search)
    vi.advanceTimersByTime(199)
    emit('finish', search)
    vi.advanceTimersByTime(1000)
    expect(loading.value).toBe(false)
})

test('a slow answer, or a failure, shows placeholders until it ends', () => {
    const search = visit('/?search=a')
    emit('start', search)
    vi.advanceTimersByTime(200)
    expect(loading.value).toBe(true)
    emit('finish', search)
    expect(loading.value).toBe(false)
})

test('typing again keeps the placeholders until the last answer', () => {
    const first = visit('/?search=a')
    const second = visit('/?search=an')
    emit('start', first)
    vi.advanceTimersByTime(200)
    interrupt(first)
    expect(loading.value).toBe(true)
    emit('start', second)
    expect(loading.value).toBe(true)
    emit('finish', second)
    expect(loading.value).toBe(false)
})

test('leaving for another page cancels the placeholders', () => {
    const search = visit('/?search=a')
    emit('start', search)
    vi.advanceTimersByTime(100)
    interrupt(search)
    emit('start', visit('/stars/nora-valmont'))
    vi.advanceTimersByTime(1000)
    expect(loading.value).toBe(false)
})

test('a change sent to the same address shows no placeholder', () => {
    emit('start', visit('/', 'post'))
    vi.advanceTimersByTime(1000)
    expect(loading.value).toBe(false)
})

test('nothing happens once the page is gone', () => {
    closePage()
    emit('start', visit('/?search=a'))
    vi.advanceTimersByTime(1000)
    expect(loading.value).toBe(false)
})
