export interface Part {
    text: string
    changed: boolean
}

const wordsOf = (text: string) => text.match(/\S+/g) ?? []

/**
 * Which words of each text belong to their longest common sequence. Two texts of 5,000 characters take about 0.1 s.
 */
const commonWords = (before: string[], after: string[]) => {
    const width = after.length + 1
    const lengths = new Uint16Array((before.length + 1) * width)

    for (let i = before.length - 1; i >= 0; i--) {
        for (let j = after.length - 1; j >= 0; j--) {
            lengths[i * width + j] =
                before[i] === after[j]
                    ? lengths[(i + 1) * width + j + 1] + 1
                    : Math.max(
                          lengths[(i + 1) * width + j],
                          lengths[i * width + j + 1]
                      )
        }
    }

    const common = { before: new Set<number>(), after: new Set<number>() }
    let i = 0
    let j = 0
    while (i < before.length && j < after.length) {
        if (before[i] === after[j]) {
            common.before.add(i++)
            common.after.add(j++)
        } else if (lengths[(i + 1) * width + j] >= lengths[i * width + j + 1]) {
            i++
        } else {
            j++
        }
    }

    return common
}

/** Cuts a text where the marks start and end. The parts put together give the text back, spaces included. */
const partsOf = (text: string, common: Set<number>): Part[] => {
    const parts: Part[] = []
    const words = wordsOf(text).length
    let word = 0

    for (const token of text.match(/\s+|\S+/g) ?? []) {
        // A space is only marked between two words that are.
        const changed = /\s/.test(token)
            ? word > 0 &&
              word < words &&
              !common.has(word - 1) &&
              !common.has(word)
            : !common.has(word++)
        const last = parts.at(-1)

        if (last?.changed === changed) last.text += token
        else parts.push({ text: token, changed })
    }

    return parts
}

/** Marks the words that differ between two texts. Spaces are kept as they are, and never count as a difference. */
export const compareWords = (before: string, after: string) => {
    const common = commonWords(wordsOf(before), wordsOf(after))

    return {
        before: partsOf(before, common.before),
        after: partsOf(after, common.after)
    }
}

export const differOnlyBySpacing = (
    before: string | null,
    after: string | null
) =>
    before !== null &&
    after !== null &&
    wordsOf(before).join(' ') === wordsOf(after).join(' ')
