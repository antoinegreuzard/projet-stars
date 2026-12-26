import { expect, test } from '@playwright/test'

// The first two are the "good" limits of Core Web Vitals, https://web.dev/articles/vitals
const LARGEST_PAINT = 2500
const LAYOUT_SHIFT = 0.1
const SCRIPTS_KB = 300

for (const path of ['/', '/stars/nora-valmont', '/login']) {
    test(`${path} is quick on a slow phone`, async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 })
        const browser = await page.context().newCDPSession(page)
        await browser.send('Emulation.setCPUThrottlingRate', { rate: 4 })
        await page.goto(path, { waitUntil: 'networkidle' })

        const measures = await page.evaluate(async () => {
            const entries = (type: string) =>
                new Promise<PerformanceEntry[]>(resolve => {
                    new PerformanceObserver(list =>
                        resolve(list.getEntries())
                    ).observe({ type, buffered: true })
                    setTimeout(() => resolve([]), 500)
                })
            const paints = await entries('largest-contentful-paint')
            const shifts = (await entries(
                'layout-shift'
            )) as (PerformanceEntry & {
                value: number
            })[]
            const scripts = performance
                .getEntriesByType('resource')
                .filter(({ name }) => name.endsWith('.js'))

            return {
                paint: paints.at(-1)?.startTime,
                shift: shifts.reduce((sum, { value }) => sum + value, 0),
                scripts:
                    scripts.reduce(
                        (sum, script) =>
                            sum +
                            (script as PerformanceResourceTiming)
                                .decodedBodySize,
                        0
                    ) / 1024
            }
        })

        expect(measures.paint).toBeGreaterThan(0)
        expect(measures.paint).toBeLessThan(LARGEST_PAINT)
        expect(measures.shift).toBeLessThan(LAYOUT_SHIFT)
        expect(measures.scripts).toBeGreaterThan(0)
        expect(measures.scripts).toBeLessThan(SCRIPTS_KB)
    })
}
