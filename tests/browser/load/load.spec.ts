import { expect, test } from '@playwright/test'

/** Visitors who ask for the page again as soon as they have it, until `goOn` says no. */
const visit = async (
    url: string,
    visitors: number,
    goOn: (sent: number) => boolean
) => {
    const statuses: Record<number, number> = {}
    const durations: number[] = []
    let sent = 0

    await Promise.all(
        Array.from({ length: visitors }, async () => {
            while (goOn(sent++)) {
                const start = performance.now()
                const answer = await fetch(url)
                await answer.arrayBuffer()
                durations.push(performance.now() - start)
                statuses[answer.status] = (statuses[answer.status] ?? 0) + 1
            }
        })
    )
    durations.sort((a, b) => a - b)
    const percentile = (part: number) =>
        Math.round(durations[Math.floor(durations.length * part)])

    return { statuses, median: percentile(0.5), p95: percentile(0.95) }
}

// Far more than the demo gets.
for (const path of ['/', '/stars/nora-valmont']) {
    test(`${path} holds the load`, async ({ baseURL }) => {
        const end = Date.now() + 10_000
        const result = await visit(
            `${baseURL}${path}`,
            20,
            () => Date.now() < end
        )
        console.log(path, result)

        expect(Object.keys(result.statuses)).toEqual(['200'])
        expect(result.p95).toBeLessThan(2000)
    })
}

test('the API slows down a client that insists, without failing', async ({
    baseURL
}) => {
    // 60 requests a minute are allowed, and a minute may end during the test.
    const { statuses } = await visit(
        `${baseURL}/api/v1/stars`,
        10,
        sent => sent < 150
    )

    expect(Object.keys(statuses)).toEqual(['200', '429'])
})
