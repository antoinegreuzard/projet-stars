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
