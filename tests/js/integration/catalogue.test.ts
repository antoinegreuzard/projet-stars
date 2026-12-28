import { setLanguage } from '@/i18n'
import { expect, test, vi } from 'vitest'
import { catalogueStar, paginated, star } from '../support/data'
import {
    click,
    find,
    openPage,
    path,
    requests,
    serverAnswers,
    settle,
    submit,
    text,
    type
} from '../support/page'

const catalogue = (values: Record<string, unknown> = {}) => ({
    stars: paginated([
        catalogueStar(),
        catalogueStar({ id: 2, slug: 'rosa', name: 'Iglesias' })
    ]),
    filters: { search: '', category: null, sort: 'name' },
    categories: ['film', 'music'],
    ...values
})

test('each star links to its page', async () => {
    await openPage('Stars/Index', catalogue())
    expect(text()).toContain('2 stars')
    expect(find('[aria-label="Nora Valmont"]').getAttribute('href')).toContain(
        '/stars/nora-valmont'
    )
})

test('the first of more than four stars takes more room', async () => {
    const stars = [1, 2, 3, 4, 5].map(id =>
        catalogueStar({ id, slug: `star-${id}` })
    )
    await openPage('Stars/Index', catalogue({ stars: paginated(stars) }))
    expect(document.querySelectorAll('.row-span-2')).toHaveLength(1)
})

const passage = (language: 'en' | 'fr', text: string, marked: string) => ({
    language,
    parts: [
        { text, marked: false },
        { text: marked, marked: true }
    ]
})

test('a passage explains why a star is found, in the language of the visitor', async () => {
    const jonas = catalogueStar({
        passages: [
            passage('en', '<b>Became</b> a ', 'comedian'),
            passage('fr', 'Devenu ', 'humoriste')
        ]
    })
    await openPage('Stars/Index', catalogue({ stars: paginated([jonas]) }))
    const shown = find('main li p[lang]')
    expect(shown.lang).toBe('en')
    expect(shown.textContent).toBe('<b>Became</b> a comedian')
    expect(find('main li mark').textContent).toBe('comedian')
    // The link keeps the name as its only label.
    expect(find('[aria-label="Nora Valmont"]').contains(shown)).toBe(false)

    // The back button restores a page loaded before the change of language.
    setLanguage('fr')
    await settle()
    expect(find('main li p[lang]').lang).toBe('fr')
    expect(find('main li mark').textContent).toBe('humoriste')
    expect(document.querySelector('main li p[lang=en]')).toBeNull()
})

test('a passage may only exist in the other language', async () => {
    setLanguage('fr')
    const jonas = catalogueStar({
        passages: [passage('en', 'Became a ', 'comedian')]
    })
    await openPage(
        'Stars/Index',
        catalogue({ stars: paginated([jonas]), language: 'fr' })
    )
    expect(find('main li p[lang]').lang).toBe('en')
})

test('the posters have the same size next to passages', async () => {
    const stars = [1, 2, 3, 4, 5].map(id =>
        catalogueStar({
            id,
            slug: `star-${id}`,
            passages: id === 5 ? [passage('en', 'A ', 'comedian')] : []
        })
    )
    await openPage('Stars/Index', catalogue({ stars: paginated(stars) }))
    expect(document.querySelector('.row-span-2')).toBeNull()
})

test.each([
    ['en', 'Search by name or biography', 'Name or biography'],
    ['fr', 'Rechercher par nom ou biographie', 'Nom ou biographie']
])(
    'the search field says what it covers, in %s',
    async (language, label, hint) => {
        await openPage('Stars/Index', catalogue({ language }))
        const field = find<HTMLInputElement>('[type=search]')
        expect(field.getAttribute('aria-label')).toBe(label)
        expect(field.placeholder).toBe(hint)
    }
)

test('typing sends one search, once the visitor stops', async () => {
    await openPage('Stars/Index', catalogue())
    vi.useFakeTimers()
    await type('[type=search]', 'ro')
    vi.advanceTimersByTime(299)
    await type('[type=search]', 'rosa')
    vi.advanceTimersByTime(299)
    expect(requests).toHaveLength(0)
    vi.advanceTimersByTime(1)
    vi.useRealTimers()
    await settle()
    expect(requests).toHaveLength(1)
    expect(requests[0].url).toContain('search=rosa')
})

test('the filters add up, and the default order stays out of the address', async () => {
    await openPage(
        'Stars/Index',
        catalogue({ filters: { search: 'nora', category: null, sort: 'name' } })
    )
    find<HTMLInputElement>('[value=music]').click()
    await settle()
    expect(requests[0].url).toContain('search=nora&category=music')
    expect(requests[0].url).not.toContain('sort')

    const sort = find<HTMLSelectElement>('select')
    sort.value = 'newest'
    sort.dispatchEvent(new Event('change'))
    await settle()
    expect(requests[1].url).toContain('sort=newest')
})

test('an empty result offers to show everyone', async () => {
    await openPage(
        'Stars/Index',
        catalogue({
            stars: paginated([]),
            filters: { search: 'zz', category: 'film', sort: 'name' }
        })
    )
    serverAnswers(() => ({ props: catalogue() }))
    await click('Show everyone')
    expect(requests[0].url).not.toMatch(/search|category/)
    expect(text()).toContain('2 stars')
})

test('the form can also be sent with the Enter key', async () => {
    await openPage('Stars/Index', catalogue())
    await submit('[role=search]')
    expect(path(requests[0])).toBe('/')
})

test('opening a profile right after typing cancels the search', async () => {
    await openPage('Stars/Index', catalogue())
    serverAnswers(() => ({
        component: 'Stars/Show',
        url: '/stars/nora-valmont',
        props: { star: star(), related: [] }
    }))
    vi.useFakeTimers()
    await type('[type=search]', 'ro')
    find('[aria-label="Nora Valmont"]').click()
    vi.advanceTimersByTime(1000)
    vi.useRealTimers()
    await settle()
    expect(requests.map(path)).toEqual(['/stars/nora-valmont'])
})

test('a profile shows its biography and the stars of its category', async () => {
    await openPage('Stars/Show', {
        star: star({ description: null, status: 'draft' }),
        related: [star({ id: 3, slug: 'kofi', first_name: 'Kofi' })]
    })
    expect(find('[lang=fr].max-w-prose').textContent).toContain('Interprète')
    expect(text()).toContain('Draft')
    expect(text()).toContain('More in film')
    expect(find('section a').getAttribute('href')).toContain('/stars/kofi')
})

test('a profile can have no biography and be the only one', async () => {
    await openPage('Stars/Show', {
        star: star({ description: null, description_fr: null }),
        related: []
    })
    expect(text()).toContain('No biography yet.')
    expect(document.querySelector('section')).toBeNull()
})
