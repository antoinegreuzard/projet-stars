import { compareWords, differOnlyBySpacing, type Part } from '@/wordDiff'
import { expect, test } from 'vitest'

/** The marked words in brackets. */
const marked = (parts: Part[]) =>
    parts.map(({ text, changed }) => (changed ? `[${text}]` : text)).join('')

const compare = (before: string, after: string) => {
    const result = compareWords(before, after)
    return [marked(result.before), marked(result.after)]
}

test.each([
    [
        'one word',
        'Plays old parts.',
        'Plays new parts.',
        'Plays [old] parts.',
        'Plays [new] parts.'
    ],
    [
        'words that follow each other',
        'a b c d',
        'a x y d',
        'a [b c] d',
        'a [x y] d'
    ],
    [
        'an added end',
        'Plays.',
        'Plays. Sings too.',
        'Plays.',
        'Plays. [Sings too.]'
    ],
    ['a removed start', 'Often plays.', 'plays.', '[Often] plays.', 'plays.'],
    ['a moved word', 'a b c', 'b c a', '[a] b c', 'b c [a]'],
    ['nothing in common', 'a b', 'c', '[a b]', '[c]'],
    ['other spaces', 'a  b\n\nc ', ' a b c', 'a  b\n\nc ', ' a b c']
])('%s', (_, before, after, markedBefore, markedAfter) => {
    expect(compare(before, after)).toEqual([markedBefore, markedAfter])
})

test('one word is found in a text of 5,000 characters', () => {
    const before = Array.from({ length: 800 }, (_, i) => `mot${i % 97}`)
    const after = before.with(400, 'autre')
    const result = compareWords(before.join('\n'), after.join('\n'))

    expect(result.before.filter(part => part.changed)).toEqual([
        { text: before[400], changed: true }
    ])
    expect(result.after.filter(part => part.changed)).toEqual([
        { text: 'autre', changed: true }
    ])
})

test('the longest texts give their content back', () => {
    const letters = (seed: number) =>
        Array.from({ length: 2500 }, (_, i) => 'abcdef'[(i * i + seed) % 6])
    const [before, after] = [letters(1).join(' '), letters(2).join('\n')]
    const result = compareWords(before, after)

    expect(result.before.map(part => part.text).join('')).toBe(before)
    expect(result.after.map(part => part.text).join('')).toBe(after)
})

test('spacing alone is recognised', () => {
    expect(differOnlyBySpacing('a b', 'a\n\nb')).toBe(true)
    expect(differOnlyBySpacing('a b', 'a c')).toBe(false)
    expect(differOnlyBySpacing(null, 'a')).toBe(false)
    expect(differOnlyBySpacing('a', null)).toBe(false)
})
