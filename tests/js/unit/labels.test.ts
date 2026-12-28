import { setLanguage } from '@/i18n'
import {
    activityLabel,
    categoryLabel,
    statusLabel,
    transitionLabel
} from '@/labels'
import { expect, test } from 'vitest'
import { activity } from '../support/data'

test('categories and statuses are translated', () => {
    expect([categoryLabel('music'), statusLabel('draft')]).toEqual([
        'Music',
        'Draft'
    ])
    setLanguage('fr')
    expect([categoryLabel('music'), statusLabel('draft')]).toEqual([
        'Musique',
        'Brouillon'
    ])
})

test.each([
    ['draft', 'published', 'Publish'],
    ['draft', 'in_review', 'Send for review'],
    ['in_review', 'draft', 'Return to draft'],
    ['published', 'draft', 'Unpublish']
] as const)('from %s to %s, the button says "%s"', (from, to, label) => {
    expect(transitionLabel(from, to)).toBe(label)
})

test('a scheduled profile is published now, before its date', () => {
    expect(transitionLabel('in_review', 'published', true)).toBe('Publish now')
})

test.each([
    ['scheduled', {}, 'scheduled it for 14 Jul 2027, 07:00 UTC'],
    ['rescheduled', {}, 'moved its publication to 14 Jul 2027, 07:00 UTC'],
    [
        'schedule_cancelled',
        {},
        'cancelled its publication on 14 Jul 2027, 07:00 UTC'
    ],
    [
        'status_changed',
        { to: 'published', plan: 'done' },
        'published it, as scheduled for 14 Jul 2027, 07:00 UTC'
    ],
    [
        'status_changed',
        { to: 'published', plan: 'cancelled' },
        'published it without waiting for 14 Jul 2027, 07:00 UTC'
    ],
    [
        'status_changed',
        { to: 'draft', plan: 'cancelled' },
        'moved it to “Draft”, which cancelled its publication on 14 Jul 2027, 07:00 UTC'
    ]
] as const)('the history of a date: %s %o', (type, details, expected) => {
    const planned_for = '2027-07-14T07:00:00.000000Z'
    expect(
        activityLabel(activity({ type, details: { ...details, planned_for } }))
    ).toBe(expected)
})

test('the history says what happened', () => {
    expect(activityLabel(activity())).toBe('created the profile')
    expect(
        activityLabel(
            activity({
                type: 'status_changed',
                details: { from: 'draft', to: 'in_review' }
            })
        )
    ).toBe('moved it to “In review”')
    expect(
        activityLabel(
            activity({
                type: 'updated',
                details: { fields: 'first_name, image, height' }
            })
        )
    ).toBe('changed the first name, portrait, height')
    expect(activityLabel(activity({ type: 'updated' }))).toBe('changed the ')
})
