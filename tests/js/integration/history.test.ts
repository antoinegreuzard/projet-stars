import type { Activity, FieldChange } from '@/types'
import { describe, expect, test } from 'vitest'
import { activity, star, user } from '../support/data'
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

const edit = (values: Partial<Activity> = {}) =>
    activity({
        id: 5,
        type: 'updated',
        details: { fields: 'name' },
        has_values: true,
        ...values
    })

const openHistory = (
    activities: Activity[],
    values: Record<string, unknown> = {}
) =>
    openPage('Dashboard/Edit', {
        auth: { user: user() },
        star: star({ status: 'draft' }),
        categories: ['film', 'stage'],
        activities,
        hasOlderActivities: false,
        returned: null,
        can: { update: true, delete: false, transitions: [] },
        ...values
    })

const answerWith = (...changes: FieldChange[]) =>
    serverAnswers(() => ({ json: { data: changes } }))

const dialog = () => find('section[aria-labelledby="history-title"] dialog')
const version = (name: string) => find(`[data-version="${name}"]`)
const entries = () => document.querySelectorAll('ol > li')

describe('a change', () => {
    test('opens with its old and new values', async () => {
        await openHistory([edit()])
        expect(requests).toHaveLength(0)
        answerWith(
            { field: 'name', before: 'Valmont', after: 'Weber' },
            { field: 'category', before: 'film', after: 'stage' },
            { field: 'description', before: 'Gone.', after: null }
        )

        await click('See what changed')

        expect(path(requests[0])).toBe(
            '/dashboard/stars/nora-valmont/history/5'
        )
        expect(dialog().hasAttribute('open')).toBe(true)
        expect(find('#change-title').textContent).toMatch(/2 Mar 2026.*10:05/)
        expect(find('dialog [role="status"]').textContent).toContain(
            'The values are shown below.'
        )
        expect(dialog().textContent).toMatch(
            /Last name.*Valmont.*Weber.*Category.*Film.*Stage.*Biography in English.*Gone\..*After.*Empty/s
        )
    })

    test('is told in French, with texts as they were written', async () => {
        await openHistory([edit()], { language: 'fr' })
        answerWith(
            { field: 'category', before: 'film', after: 'stage' },
            {
                field: 'description_fr',
                before: null,
                after: '<b>Joue</b>'
            }
        )

        await click('Voir ce qui a changé')

        expect(dialog().textContent).toMatch(/Catégorie.*Cinéma.*Scène/s)
        expect(dialog().textContent).toMatch(/Vide.*<b>Joue<\/b>/s)
        expect(find('[data-version="after"][lang="fr"]').innerHTML).toContain(
            '&lt;b&gt;'
        )
    })

    test('marks the words that differ in a biography', async () => {
        await openHistory([edit()])
        answerWith({
            field: 'description',
            before: 'Plays old parts.',
            after: 'Plays new parts.'
        })

        await click('See what changed')

        const removed = find('del')
        const added = find('ins')
        expect([removed.textContent, removed.dataset.label]).toEqual([
            'old',
            'removed:'
        ])
        expect([added.textContent, added.dataset.label]).toEqual([
            'new',
            'added:'
        ])
        expect(version('before').textContent).toBe('Plays old parts.')
        expect(version('after').textContent).toBe('Plays new parts.')
        expect(dialog().textContent).not.toContain('Only the spacing')
    })

    test('says when only the spacing differs', async () => {
        await openHistory([edit()])
        answerWith({ field: 'description', before: 'a b', after: 'a\n\nb' })

        await click('See what changed')

        expect(dialog().textContent).toContain('Only the spacing differs.')
        expect(document.querySelector('del, ins')).toBeNull()
    })

    test('can be asked for again after an error', async () => {
        await openHistory([edit()])
        serverAnswers(() => ({ status: 500 }))
        await click('See what changed')
        expect(dialog().textContent).toContain('This could not be loaded.')

        answerWith({ field: 'name', before: 'Valmont', after: 'Weber' })
        await click('Try again')

        expect(document.activeElement).toBe(find('#change-title'))
        expect(dialog().textContent).toContain('Weber')
        expect(dialog().textContent).not.toContain('could not')
    })

    test('never shows the values of another one', async () => {
        await openHistory([edit({ id: 5 }), edit({ id: 4 })])
        let answerFirst = () => {}
        serverAnswers(request =>
            path(request)?.endsWith('/5')
                ? new Promise(resolve => {
                      answerFirst = () =>
                          resolve({
                              json: {
                                  data: [
                                      {
                                          field: 'name',
                                          before: 'Slow',
                                          after: 'Late'
                                      }
                                  ]
                              }
                          })
                  })
                : {
                      json: {
                          data: [
                              { field: 'name', before: 'Lang', after: 'Weber' }
                          ]
                      }
                  }
        )

        const [first, second] = document.querySelectorAll('li button')
        ;(first as HTMLElement).click()
        await settle()
        expect(dialog().textContent).toContain('Loading…')
        await click('Close')
        ;(second as HTMLElement).click()
        await settle()
        answerFirst()
        await settle()

        expect(dialog().textContent).toContain('Lang')
        expect(dialog().textContent).not.toContain('Slow')
    })

    test('leaves the form as it was', async () => {
        await openHistory([edit()])
        answerWith({ field: 'name', before: 'Valmont', after: 'Weber' })
        await type('#name', 'Typed')

        await click('See what changed')
        await click('Close')

        expect(find<HTMLInputElement>('#name').value).toBe('Typed')
        expect(dialog().hasAttribute('open')).toBe(false)
    })
})

test.each([
    [{ fields: 'name' }, 'were not kept at the time'],
    [{ fields: 'name', values: 'deleted' }, 'only those of the last 50 edits'],
    [{ fields: 'name', values: 'limit' }, 'history storage is full']
] as const)('an edit without values says why: %o', async (details, reason) => {
    await openHistory([edit({ details, has_values: false })])

    expect(find('ol').textContent).toContain(reason)
    expect(() => control('See what changed')).toThrow()
})

test('an edit of the portrait alone has nothing to open', async () => {
    await openHistory([
        edit({
            details: { fields: 'image', portrait: 'replaced' },
            has_values: false
        })
    ])

    expect(find('ol').textContent).toContain('changed the portrait (replaced)')
    expect(find('ol').textContent).not.toContain('previous values')
    expect(() => control('See what changed')).toThrow()
})

describe('older entries', () => {
    const page = [activity({ id: 9 }), activity({ id: 8 })]

    test('are not offered when there are none', async () => {
        await openHistory(page)
        expect(text()).toContain('History')
        expect(() => control('Show older changes')).toThrow()
    })

    test('follow the others, down to the first one', async () => {
        await openHistory(page, { hasOlderActivities: true })
        serverAnswers(({ url }) => ({
            json: url.includes('before=8')
                ? { data: [activity({ id: 7 })], has_older: true }
                : {
                      data: [activity({ id: 6, user: 'Camille' })],
                      has_older: false
                  }
        }))

        await click('Show older changes')
        expect(entries()).toHaveLength(3)
        expect(document.activeElement).toBe(entries()[2])

        await click('Show older changes')
        expect(requests[1].url).toContain('before=7')
        expect(entries()[3].textContent).toContain('Camille')
        expect(() => control('Show older changes')).toThrow()
    })

    test('can be asked for again after an error', async () => {
        await openHistory(page, { hasOlderActivities: true })
        serverAnswers(() => ({ status: 500 }))
        await click('Show older changes')
        expect(find('[role="alert"]').textContent).toContain('not be loaded')

        serverAnswers(() => ({
            json: { data: [activity({ id: 7 })], has_older: false }
        }))
        await click('Try again')

        expect(entries()).toHaveLength(3)
        expect(document.querySelector('[role="alert"]')).toBeNull()
    })

    test('stay when the page comes back with the same ones', async () => {
        await openHistory(page, { hasOlderActivities: true })
        serverAnswers(() => ({
            json: { data: [activity({ id: 7 })], has_older: false }
        }))
        await click('Show older changes')

        serverAnswers(() => ({ props: { activities: [...page] } }))
        await submit()

        expect(entries()).toHaveLength(3)
    })

    test('leave when the page brings a new one, to keep the list whole', async () => {
        await openHistory(page, { hasOlderActivities: true })
        serverAnswers(() => ({
            json: { data: [activity({ id: 7 })], has_older: false }
        }))
        await click('Show older changes')

        serverAnswers(() => ({
            props: {
                activities: [activity({ id: 10 }), activity({ id: 9 })],
                hasOlderActivities: true
            }
        }))
        await submit()

        expect(entries()).toHaveLength(2)
        control('Show older changes')
    })
})
