// @vitest-environment node
import { expect, test, vi } from 'vitest'
import { paginated, star } from '../support/data'
import { servePage } from '../support/page'
import { ziggy } from '../support/ziggy'

const createServer = vi.hoisted(() => vi.fn())
vi.mock('@inertiajs/vue3/server', () => ({ default: createServer }))

test('the server draws each page in its own language', async () => {
    await import('@/ssr')
    const render = createServer.mock.calls[0][0]
    const draw = (language: string) =>
        render(
            servePage('Stars/Index', {
                stars: paginated([star()]),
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
