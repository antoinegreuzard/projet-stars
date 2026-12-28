import {
    biography,
    formatDate,
    formatLocalDateTime,
    setLanguage,
    starCount,
    t
} from '@/i18n'
import { describe, expect, test } from 'vitest'
import { star } from '../support/data'

test('the language is also set on the document', () => {
    setLanguage('fr')
    expect(document.documentElement.lang).toBe('fr')
})

test('a text is translated and completed', () => {
    expect(t('Page :page of :last', { page: 2, last: 3 })).toBe('Page 2 of 3')
    setLanguage('fr')
    expect(t('Page :page of :last', { page: 2, last: 3 })).toBe('Page 2 sur 3')
})

test('a name is written as it is, even with special characters', () => {
    expect(t('Delete :name?', { name: '$& $1' })).toBe('Delete $& $1?')
})

test.each([
    ['en', 0, '0 stars'],
    ['en', 1, '1 star'],
    ['en', 2, '2 stars'],
    ['fr', 0, '0 star'],
    ['fr', 1, '1 star'],
    ['fr', 2, '2 stars']
] as const)('in %s, %i gives "%s"', (language, count, expected) => {
    setLanguage(language)
    expect(starCount(count)).toBe(expected)
})

test('dates are in UTC and in the language of the page', () => {
    const date = '2026-03-01T23:30:00Z'
    expect(formatDate(date)).toBe('1 Mar 2026')
    expect(formatDate(date, { timeStyle: 'short' })).toContain('23:30')
    setLanguage('fr')
    expect(formatDate(date)).toBe('1 mars 2026')
})

test.each([
    ['en', '2027-07-14T07:00:00Z', 'Europe/Paris', '14 Jul 2027, 09:00 UTC+2'],
    [
        'fr',
        '2027-07-14T07:00:00Z',
        'Europe/Paris',
        '14 juil. 2027, 09:00 UTC+2'
    ],
    ['en', '2027-01-14T07:00:00Z', 'Europe/Paris', '14 Jan 2027, 08:00 UTC+1'],
    [
        'en',
        '2027-07-14T07:00:00Z',
        'Asia/Kolkata',
        '14 Jul 2027, 12:30 UTC+5:30'
    ]
] as const)(
    'in %s, %s in %s is written with its zone',
    (language, date, zone, expected) => {
        setLanguage(language)
        expect(formatLocalDateTime(date, zone)).toBe(expected)
    }
)

describe('biography', () => {
    test('is in the language of the visitor', () => {
        expect(biography(star())?.text).toBe('Plays detectives.')
        setLanguage('fr')
        expect(biography(star())?.text).toBe('Interprète des détectives.')
    })

    test('falls back on the other language, and says so', () => {
        expect(biography(star({ description: null }))?.language).toBe('fr')
        setLanguage('fr')
        expect(biography(star({ description_fr: '' }))?.language).toBe('en')
    })

    test('can be missing', () => {
        expect(
            biography(star({ description: null, description_fr: null }))
        ).toBeNull()
    })
})
