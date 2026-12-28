import { expect, test, vi } from 'vitest'
import { nextTick } from 'vue'
import { catalogueStar, paginated, star, user } from '../support/data'
import { find, openPage, text } from '../support/page'

const startSlowVisit = async (path: string) => {
    vi.useFakeTimers()
    document.dispatchEvent(
        new CustomEvent('inertia:start', {
            detail: {
                visit: { method: 'get', url: new URL(path, location.href) }
            }
        })
    )
    vi.advanceTimersByTime(200)
    vi.useRealTimers()
    await nextTick()
}

const catalogue = {
    filters: { search: 'zz', category: null, sort: 'name' },
    categories: ['film']
}
const dashboard = {
    auth: { user: user() },
    filters: { search: 'zz', status: null },
    counts: []
}

// https://github.com/antoinegreuzard/projet-stars/pull/921
test('an empty list keeps its message while it loads', async () => {
    await openPage('Stars/Index', { ...catalogue, stars: paginated([]) })
    await startSlowVisit('/')
    expect(text()).toContain('No star matches this search.')
    expect(document.querySelector('.skeleton')).toBeNull()

    await openPage(
        'Dashboard/Index',
        { ...dashboard, stars: paginated([]) },
        '/dashboard'
    )
    await startSlowVisit('/dashboard')
    expect(text()).toContain('No profile here.')
    expect(document.querySelector('.skeleton')).toBeNull()
})

// https://github.com/antoinegreuzard/projet-stars/pull/921
test('the placeholders are as many as the stars they replace', async () => {
    const stars = paginated([1, 2, 3, 4, 5].map(id => catalogueStar({ id })))
    await openPage('Stars/Index', { ...catalogue, stars })
    await startSlowVisit('/')
    expect(document.querySelectorAll('li .skeleton')).toHaveLength(5)
    expect(document.querySelectorAll('.row-span-2')).toHaveLength(1)
})

test('the placeholders keep the room of the passages', async () => {
    const passages = [
        { language: 'en' as const, parts: [{ text: 'comedian', marked: true }] }
    ]
    const stars = [1, 2, 3, 4, 5].map(id => catalogueStar({ id, passages }))
    await openPage('Stars/Index', { ...catalogue, stars: paginated(stars) })
    await startSlowVisit('/')
    expect(
        document.querySelectorAll('ul[aria-hidden] .search-passage.invisible')
    ).toHaveLength(5)
    expect(document.querySelector('.row-span-2')).toBeNull()
})

// https://github.com/antoinegreuzard/projet-stars/pull/921
test('a loading row keeps its name, so that its height does not change', async () => {
    const name = 'A name long enough to take three lines on a phone'
    const stars = paginated([star({ name })])
    await openPage('Dashboard/Index', { ...dashboard, stars }, '/dashboard')
    await startSlowVisit('/dashboard')
    expect(find('li .skeleton.text-transparent').textContent).toContain(name)
})
