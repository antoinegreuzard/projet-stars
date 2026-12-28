// @vitest-environment node
import { expect, test, vi } from 'vitest'
import { catalogueStar, paginated, star } from '../support/data'
import { servePage } from '../support/page'
import { ziggy } from '../support/ziggy'

const createServer = vi.hoisted(() => vi.fn())
vi.mock('@inertiajs/vue3/server', () => ({ default: createServer }))

// Only the browser gets this one, from app.ts.
Reflect.deleteProperty(globalThis, 'route')

await import('@/ssr')
const render = createServer.mock.calls[0][0]

test('the server draws each page in its own language', async () => {
    const draw = (language: string) =>
        render(
            servePage('Stars/Index', {
                stars: paginated([catalogueStar()]),
                filters: { search: '', category: null, sort: 'name' },
                categories: ['film'],
                language,
                ziggy
            })
        )

    const french = await draw('fr')
    expect(french.head.join('')).toMatch(/<title[^>]*>Stars - /)
    expect(french.body).toContain('Qui cherchez-vous')
    expect(french.body).toContain('/stars/nora-valmont')
    expect((await draw('en')).body).toContain('Who are you looking for?')
})

test('search engines get the address and the description of each page', async () => {
    const head = async (component: string, props: Record<string, unknown>) =>
        (
            await render(
                servePage(component, { ...props, language: 'en', ziggy })
            )
        ).head.join('')

    const list = await head('Stars/Index', {
        stars: paginated([catalogueStar()], { current_page: 2, last_page: 2 }),
        filters: { search: 'nora', category: 'film', sort: 'newest' },
        categories: ['film']
    })
    expect(list).toMatch(
        /rel="canonical" href="[^"]*\?category=film&(amp;)?page=2"/
    )
    expect(list).toContain('Browse a directory of stars')

    const profile = await head('Stars/Show', {
        star: star({
            description: `Plays\n detectives ${'very '.repeat(40)}well.`,
            image: 'http://localhost/portrait.webp'
        }),
        related: []
    })
    expect(profile).toMatch(/rel="canonical" href="[^"]*\/stars\/nora-valmont"/)
    expect(profile).toMatch(/content="Plays detectives [^"]{100,140} very…"/)
    expect(profile).toMatch(
        /property="og:image" content="http:\/\/localhost\/portrait.webp"/
    )
})
