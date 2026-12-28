import { expect, test, vi } from 'vitest'
import { catalogueStar, paginated } from '../support/data'
import { ziggy } from '../support/ziggy'
import { click, find, servePage, serverAnswers, settle } from '../support/page'

const catalogue = {
    stars: paginated([catalogueStar()]),
    filters: { search: '', category: null, sort: 'name' },
    categories: ['film']
}

test('the browser draws the page sent by Laravel, then follows its language', async () => {
    const page = servePage('Stars/Index', {
        ...catalogue,
        language: 'fr',
        ziggy
    })
    document.body.innerHTML = `<script data-page="app" type="application/json">${JSON.stringify(page)}</script><div id="app"></div>`

    // The page itself brings the routes.
    Reflect.deleteProperty(globalThis, 'route')
    Reflect.deleteProperty(globalThis, 'Ziggy')
    await import('@/app')
    await vi.waitFor(() =>
        expect(find('h1').textContent).toContain('Qui cherchez-vous')
    )
    await vi.waitFor(() => expect(document.title).toMatch(/^Stars - /))

    serverAnswers(() => ({ props: { language: 'en' } }))
    await click('English')
    await settle()
    expect(document.documentElement.lang).toBe('en')
    expect(find('h1').textContent).toContain('Who are you looking for?')
})
