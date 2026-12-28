import type { Status } from '@/types'
import { afterEach, beforeEach, describe, expect, test, vi } from 'vitest'
import { demo, star, user } from '../support/data'
import {
    click,
    control,
    find,
    openPage,
    path,
    requests,
    serverAnswers,
    submit,
    text,
    type
} from '../support/page'

const date = '2027-07-14T07:00:00.000000Z'
const editor = { user: user({ role: 'editor', is_editor: true }) }

const edit = (values: Record<string, unknown> = {}) => ({
    auth: editor,
    star: { ...star({ status: 'in_review' }), scheduled_for: null },
    categories: ['film'],
    activities: [],
    hasOlderActivities: false,
    returned: null,
    can: {
        update: true,
        delete: true,
        transitions: ['draft', 'published'] as Status[]
    },
    ...values
})
const scheduled = {
    star: { ...star({ status: 'in_review' }), scheduled_for: date }
}
const field = () => find<HTMLInputElement>('#scheduled_for')

beforeEach(() => {
    vi.stubEnv('TZ', 'Europe/Paris')
    vi.setSystemTime('2027-01-10T12:00:00Z')
})
afterEach(() => {
    vi.useRealTimers()
    vi.unstubAllEnvs()
})

describe('choosing a date', () => {
    test('sends the time of the device in UTC, and says what was understood', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        expect(field().value).toBe('')
        expect(field().min).toBe('2027-01-10T13:01')
        expect(field().max).toBe('2028-01-10T13:00')

        await type('#scheduled_for', '2027-01-14T09:00')
        expect(find('dialog[open] [role=status]').textContent).toContain(
            'Publication on 14 Jan 2027, 09:00 UTC+1'
        )
        await submit('dialog[open] form')

        expect(requests[0].method).toBe('put')
        expect(path(requests[0])).toBe('/dashboard/stars/nora-valmont/schedule')
        expect(requests[0].data).toEqual({
            scheduled_for: '2027-01-14T08:00:00.000Z',
            seen: '2026-03-02T10:00:00.000000Z'
        })
        expect(document.querySelector('dialog[open]')).toBeNull()
    })

    test('moves the focus to the date, since its button is gone', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        await type('#scheduled_for', '2027-07-14T09:00')
        serverAnswers(() => ({ props: scheduled }))
        await submit('dialog[open] form')
        expect(document.activeElement).toBe(find('#planned-title'))
    })

    test('says what happens to a draft', async () => {
        await openPage('Dashboard/Edit', edit())
        expect(text()).not.toContain('goes to review now')
        await openPage(
            'Dashboard/Edit',
            edit({
                star: { ...star({ status: 'draft' }), scheduled_for: null }
            })
        )
        expect(text()).toContain('goes to review now')
    })

    test('says nothing of a year being typed, nor of a past date', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        for (const value of ['0202-07-14T09:00', '2027-01-10T12:59']) {
            await type('#scheduled_for', value)
            expect(find('dialog[open] [role=status]').textContent?.trim()).toBe(
                ''
            )
        }
    })

    test('offers one year to the minute, even across a clock change', async () => {
        vi.setSystemTime('2027-10-30T10:00:00Z')
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        // 12:00 in Paris today, but 11:00 next year: the clocks have changed.
        expect(field().max).toBe('2028-10-30T11:00')
    })

    test('shows the real time when the clock change skips the chosen one', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        await type('#scheduled_for', '2027-03-28T02:30')
        expect(find('dialog[open] [role=status]').textContent).toContain(
            '28 Mar 2027, 03:30 UTC+2'
        )
    })

    test('keeps the window open when the date is refused', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        serverAnswers(() => ({
            props: { errors: { scheduled_for: 'Choose a time in the future.' } }
        }))
        await submit('dialog[open] form')
        expect(requests[0].data).toMatchObject({ scheduled_for: '' })
        expect(find('#scheduled_for-error').textContent).toContain('future')
        expect(document.activeElement).toBe(field())
    })

    test('closes the window when the profile is already published', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Schedule')
        serverAnswers(() => ({ props: { errors: { status: 'Too late.' } } }))
        await submit('dialog[open] form')
        expect(document.querySelector('dialog[open]')).toBeNull()
        expect(find('[role=alert]').textContent).toContain('Too late.')
    })

    test.each(['Publish', 'Schedule'])(
        'shows the text that someone else wrote when "%s" is refused',
        async button => {
            await openPage('Dashboard/Edit', edit())
            serverAnswers(() => ({
                props: {
                    errors: { status: 'This profile has changed.' },
                    star: {
                        ...edit().star,
                        description: 'New text.',
                        updated_at: '2026-03-03T10:00:00.000000Z'
                    }
                }
            }))
            await click(button)
            if (button === 'Schedule') {
                await type('#scheduled_for', '2027-07-14T09:00')
                await submit('dialog[open] form')
            }
            expect(find<HTMLTextAreaElement>('#description').value).toBe(
                'New text.'
            )
            expect(text()).toContain('This profile has changed.')
            expect(control('Publish').hasAttribute('disabled')).toBe(false)
        }
    )

    test('keeps what is being typed when the profile changes', async () => {
        await openPage('Dashboard/Edit', edit(scheduled))
        await type('#description', 'Being typed.')
        serverAnswers(() => ({
            props: {
                star: {
                    ...edit().star,
                    updated_at: '2026-03-03T10:00:00.000000Z'
                }
            }
        }))
        await click('Cancel the publication')
        expect(find<HTMLTextAreaElement>('#description').value).toBe(
            'Being typed.'
        )
    })

    test('warns on the demo only', async () => {
        await openPage('Dashboard/Edit', edit())
        expect(text()).not.toContain('The demo falls asleep')
        await openPage('Dashboard/Edit', edit({ demo }))
        expect(text()).toContain('The demo falls asleep')
    })
})

describe('a scheduled profile', () => {
    test('shows its date, which can be moved', async () => {
        await openPage('Dashboard/Edit', edit(scheduled))
        expect(find('#planned-title').textContent).toContain(
            'Publication on 14 Jul 2027, 09:00 UTC+2'
        )
        await click('Change the date')
        expect(field().value).toBe('2027-07-14T09:00')
    })

    test('can be cancelled or published now', async () => {
        await openPage('Dashboard/Edit', edit(scheduled))
        await click('Cancel the publication')
        expect(requests[0].method).toBe('delete')
        expect(path(requests[0])).toBe('/dashboard/stars/nora-valmont/schedule')
        await click('Publish now')
        expect(requests[1].data).toMatchObject({ status: 'published' })
    })

    test('gives the focus to the button that schedules, once cancelled', async () => {
        await openPage('Dashboard/Edit', edit(scheduled))
        serverAnswers(() => ({ props: { star: edit().star } }))
        await click('Cancel the publication')
        expect(document.activeElement).toBe(control('Schedule'))
    })

    test('warns its author, who cannot change the date', async () => {
        await openPage(
            'Dashboard/Edit',
            edit({
                ...scheduled,
                auth: { user: user() },
                can: { update: false, delete: false, transitions: ['draft'] }
            })
        )
        expect(find('#planned-title').textContent).toContain('14 Jul 2027')
        expect(() => control('Change the date')).toThrow()

        await click('Return to draft')
        expect(requests).toHaveLength(0)
        const dialog = find('dialog[open]')
        expect(dialog.textContent).toMatch(/14 Jul 2027.*will be cancelled/s)
        expect(dialog.querySelector('#comment')).toBeNull()
        await submit('dialog[open] form')
        expect(requests[0].data).toMatchObject({ status: 'draft' })
    })
})
