import { describe, expect, test } from 'vitest'
import { paginated, star, user } from '../support/data'
import {
    control,
    find,
    openPage,
    requests,
    submit,
    text,
    type
} from '../support/page'

const dashboard = (values: Record<string, unknown> = {}) => ({
    auth: { user: user() },
    stars: paginated([{ ...star({ status: 'draft' }), scheduled_for: null }]),
    filters: { search: '', status: null, scheduled: false },
    counts: [
        { status: 'draft', total: 1 },
        { status: 'in_review', total: 2 },
        { status: 'published', total: 0 }
    ],
    scheduledCount: 1,
    ...values
})

test('a contributor sees their profiles, an editor sees all of them', async () => {
    await openPage('Dashboard/Index', dashboard())
    expect(find('h1').textContent).toContain('Your profiles')
    await openPage(
        'Dashboard/Index',
        dashboard({
            auth: { user: user({ role: 'editor', is_editor: true }) }
        })
    )
    expect(find('h1').textContent).toContain('All profiles')
    expect(text()).not.toContain('on hold')
})

test('an editor without two-factor authentication is told what to do', async () => {
    await openPage(
        'Dashboard/Index',
        dashboard({ auth: { user: user({ role: 'editor' }) } })
    )
    expect(find('h1').textContent).toContain('Your profiles')
    expect(text()).toContain('Your editor rights are on hold')
    expect(find('main section a').getAttribute('href')).toContain('/profile')
})

test('each row leads to the form of the profile', async () => {
    await openPage('Dashboard/Index', dashboard())
    const row = find('main ul a')
    expect(row.getAttribute('href')).toContain('/dashboard/stars/nora-valmont')
    expect(row.textContent).toContain('2 Mar 2026')
})

test('the tabs count the profiles and keep the search', async () => {
    await openPage(
        'Dashboard/Index',
        dashboard({ filters: { search: 'nora', status: 'draft' } })
    )
    const tabs = find('[aria-label=Status]')
    expect(tabs.textContent).toMatch(/All\s*3.*Draft\s*1.*In review\s*2/s)
    expect(find('[aria-current=page]').textContent).toContain('Draft')
    expect(tabs.querySelectorAll('a')[2].getAttribute('href')).toMatch(
        /status=in_review&search=nora/
    )
})

test('a search keeps the status', async () => {
    await openPage(
        'Dashboard/Index',
        dashboard({ filters: { search: '', status: 'draft' } })
    )
    await type('[type=search]', 'nora')
    await submit('[role=search]')
    expect(requests[0].url).toContain('search=nora&status=draft')

    await openPage('Dashboard/Index', dashboard())
    await submit('[role=search]')
    expect(requests[0].url).not.toMatch(/search|status/)
})

test('the scheduled profiles have a tab and show their date', async () => {
    await openPage(
        'Dashboard/Index',
        dashboard({
            stars: paginated([
                {
                    ...star({ status: 'in_review' }),
                    scheduled_for: '2027-07-14T07:00:00.000000Z'
                }
            ]),
            filters: { search: 'nora', status: null, scheduled: true }
        })
    )
    const tab = find('[aria-current=page]')
    expect(tab.textContent).toMatch(/Scheduled\s*1/)
    expect(tab.getAttribute('href')).toMatch(/scheduled=1&search=nora/)
    expect(find('[aria-label=Status]').textContent).toMatch(/All\s*3/)
    expect(find('main ul a').textContent).toMatch(
        /Publication on 14 Jul 2027, \d\d:\d\d UTC/
    )

    await submit('[role=search]')
    expect(requests[0].url).toContain('scheduled=1')
})

describe('an empty list', () => {
    test('invites to write a first profile', async () => {
        await openPage('Dashboard/Index', dashboard({ stars: paginated([]) }))
        expect(control('Add your first star').getAttribute('href')).toContain(
            '/dashboard/stars/create'
        )
    })

    test('offers to leave the filters', async () => {
        await openPage(
            'Dashboard/Index',
            dashboard({
                stars: paginated([]),
                filters: { search: '', status: 'draft' }
            })
        )
        expect(text()).toContain('No profile here.')
        control('Show all profiles')
    })
})
