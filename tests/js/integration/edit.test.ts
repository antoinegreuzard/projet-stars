import type { Status } from '@/types'
import { describe, expect, test, vi } from 'vitest'
import { activity, dashboardStar, demo, user } from '../support/data'
import {
    click,
    control,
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

const editor = { user: user({ role: 'editor', is_editor: true }) }

const edit = (values: Record<string, unknown> = {}) => ({
    auth: { user: user() },
    star: dashboardStar({ status: 'draft' }),
    categories: ['film', 'music'],
    activities: [],
    hasOlderActivities: false,
    returned: null,
    can: { update: true, delete: true, transitions: ['in_review'] as Status[] },
    ...values
})

/** What a form with a file sends, as plain values. */
const sent = (index = 0) => {
    const { data } = requests[index]
    return data instanceof FormData ? Object.fromEntries(data) : data
}

const choosePortrait = async () => {
    const input = find<HTMLInputElement>('#image')
    Object.defineProperty(input, 'files', {
        configurable: true,
        value: [new File(['x'], 'nora.png', { type: 'image/png' })]
    })
    input.dispatchEvent(new Event('change'))
    await settle()
}

describe('a new profile', () => {
    const blank = {
        star: null,
        can: { update: true, delete: false, transitions: [] }
    }

    test('is created, with a poster that follows what is typed', async () => {
        await openPage('Dashboard/Edit', edit(blank))
        expect(find('h1').textContent).toBe('Add a star')
        expect(find('.poster-initials').textContent).toBe('?')
        await type('#first_name', 'Rosa')
        await type('#name', 'Iglesias')
        expect(find('.poster-initials').textContent).toBe('RI')
        await type('#description', 'Dances.')
        await type('#description_fr', 'Danse.')
        await submit()
        expect(requests[0].method).toBe('post')
        expect(path(requests[0])).toBe('/dashboard/stars')
        expect(sent()).toMatchObject({
            first_name: 'Rosa',
            category: 'film',
            description_fr: 'Danse.'
        })
    })

    test('shows the errors of the server', async () => {
        await openPage('Dashboard/Edit', edit(blank))
        serverAnswers(() => ({
            props: {
                errors: {
                    name: 'Name it.',
                    category: 'Choose one.',
                    image: 'Too big.'
                }
            }
        }))
        await submit()
        expect(find('#name-error').textContent).toContain('Name it.')
        expect(text()).toContain('Choose one.')
        expect(find('#image-hint').textContent).toContain('Too big.')
    })
})

describe('an existing profile', () => {
    test('has to be saved before its status changes', async () => {
        await openPage('Dashboard/Edit', edit())
        const send = control('Send for review') as HTMLButtonElement
        expect(send.disabled).toBe(false)
        const category = find<HTMLSelectElement>('#category')
        category.value = 'music'
        category.dispatchEvent(new Event('change'))
        await settle()
        expect(send.disabled).toBe(true)
        expect(text()).toContain('Save your changes first.')

        await submit()
        expect(sent()).toMatchObject({ _method: 'put', category: 'music' })
        expect(send.disabled).toBe(false)
    })

    test('takes a portrait, previewed before it is sent', async () => {
        const release = vi.spyOn(URL, 'revokeObjectURL')
        await openPage('Dashboard/Edit', edit())
        await choosePortrait()
        expect(find('.poster img').getAttribute('src')).toMatch(/^blob:/)
        await choosePortrait()
        expect(release).toHaveBeenCalledOnce()
        await submit()
        expect(sent()).toMatchObject({ image: expect.any(File) })
        expect(document.querySelector('.poster img')).toBeNull()
    })

    test('loses its portrait on request', async () => {
        await openPage(
            'Dashboard/Edit',
            edit({ star: dashboardStar({ image: '/nora.webp' }) })
        )
        await click('Remove the portrait')
        expect(document.querySelector('.poster img')).toBeNull()
        await submit()
        expect(sent()).toMatchObject({ remove_image: true })
    })

    test('is deleted after a confirmation', async () => {
        await openPage('Dashboard/Edit', edit())
        await click('Delete')
        expect(requests).toHaveLength(0)
        const dialog = find<HTMLDialogElement>('dialog[open]')
        expect(dialog.textContent).toContain('Delete Nora Valmont?')
        await submit('dialog[open] form')
        expect(requests[0].method).toBe('delete')
    })

    test('can be locked', async () => {
        await openPage(
            'Dashboard/Edit',
            edit({ can: { update: false, delete: false, transitions: [] } })
        )
        expect(find<HTMLFieldSetElement>('fieldset').disabled).toBe(true)
        expect(text()).toContain('This profile can no longer be edited here.')
    })

    test('takes no portrait on the demo', async () => {
        await openPage('Dashboard/Edit', edit({ demo }))
        expect(document.querySelector('#image')).toBeNull()
        expect(text()).toContain('Portrait uploads are turned off')
    })
})

describe('the status', () => {
    const inReview = {
        auth: editor,
        star: dashboardStar({ status: 'in_review' }),
        can: {
            update: true,
            delete: true,
            transitions: ['draft', 'published'] as Status[]
        }
    }

    test('changes at once, without a comment', async () => {
        await openPage('Dashboard/Edit', edit(inReview))
        await click('Publish')
        expect(requests[0].method).toBe('patch')
        expect(sent()).toEqual({
            status: 'published',
            seen: 'version-1'
        })
    })

    test('lets an editor explain a return to draft', async () => {
        await openPage('Dashboard/Edit', edit(inReview))
        await click('Return to draft')
        await type('#comment', 'Add a date.')
        await submit('dialog[open] form')
        expect(sent()).toMatchObject({
            status: 'draft',
            comment: 'Add a date.'
        })
        expect(document.querySelector('dialog[open]')).toBeNull()
    })

    test('keeps the window open when the comment is refused', async () => {
        await openPage('Dashboard/Edit', edit(inReview))
        await click('Return to draft')
        serverAnswers(() => ({ props: { errors: { comment: 'Too long.' } } }))
        await submit('dialog[open] form')
        expect(find('dialog[open]').textContent).toContain('Too long.')
    })

    test('closes the window when the change itself is refused', async () => {
        await openPage('Dashboard/Edit', edit(inReview))
        await click('Return to draft')
        serverAnswers(() => ({ props: { errors: { status: 'Not allowed.' } } }))
        await submit('dialog[open] form')
        expect(document.querySelector('dialog[open]')).toBeNull()
        expect(find('[role=alert]').textContent).toContain('Not allowed.')
    })

    test('asks nothing to an author who takes their profile back', async () => {
        await openPage(
            'Dashboard/Edit',
            edit({ ...inReview, auth: { user: user() } })
        )
        await click('Return to draft')
        expect(sent()).toMatchObject({ status: 'draft' })
    })
})

describe('the history', () => {
    test('names who did what, and why', async () => {
        const returned = activity({
            id: 2,
            type: 'status_changed',
            details: { to: 'draft', comment: 'Add a date.' },
            user: 'Camille'
        })
        await openPage(
            'Dashboard/Edit',
            edit({
                star: dashboardStar(),
                activities: [returned, activity({ user: null })],
                returned
            })
        )
        expect(find('#returned-title').textContent).toContain(
            'Comment from Camille'
        )
        expect(find('ol').textContent).toMatch(
            /Camille.*“Draft”.*Add a date\..*A deleted account.*created/s
        )
        control('View page')
    })

    test('keeps the comment of a deleted account', async () => {
        await openPage(
            'Dashboard/Edit',
            edit({
                returned: activity({ user: null, details: { comment: 'Hm.' } })
            })
        )
        expect(text()).toContain('Comment from a deleted account')
    })
})
