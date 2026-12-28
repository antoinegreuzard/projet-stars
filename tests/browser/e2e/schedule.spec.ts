import { expect, type Page, test } from '@playwright/test'
import { accounts, logIn, uniqueName, writeDraft } from '../site'

test.use({ timezoneId: 'Europe/Paris' })

/** Noon in Paris, in some days. */
const noonIn = (days: number) => {
    const date = new Date(Date.now() + days * 86_400_000)
    return `${date.toISOString().slice(0, 10)}T12:00`
}

const planned = (page: Page) =>
    page.getByRole('region', { name: /^Publication on/ })

test('an editor schedules a draft, moves the date, then cancels it', async ({
    browser,
    page
}) => {
    const name = uniqueName()
    await logIn(page, accounts.editor)
    const form = await writeDraft(page, name)

    await page.getByRole('button', { name: 'Schedule' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Date and time').fill(noonIn(10))
    await expect(dialog.getByRole('status')).toContainText(/12:00 UTC\+[12]/)
    await dialog.getByRole('button', { name: 'Schedule' }).click()
    await expect(page.getByText('Publication scheduled.')).toBeVisible()
    await expect(planned(page)).toContainText('12:00 UTC')
    await expect(page.getByText('In review', { exact: true })).toBeVisible()

    const visitor = await (await browser.newContext()).newPage()
    const answer = await visitor.goto(form.replace('/dashboard', ''))
    expect(answer?.status()).toBe(404)

    await page.getByRole('button', { name: 'Change the date' }).click()
    await expect(dialog.getByLabel('Date and time')).toHaveValue(noonIn(10))
    await dialog.getByLabel('Date and time').fill(noonIn(20))
    await dialog.getByRole('button', { name: 'Change the date' }).click()
    await expect(dialog).toBeHidden()

    await page.goto('/dashboard')
    await page.getByRole('link', { name: /^Scheduled/ }).click()
    await expect(
        page.getByRole('link', { name: `Alma ${name}` })
    ).toContainText('Publication on')

    await page.goto(form)
    await page.getByRole('button', { name: 'Cancel the publication' }).click()
    await expect(
        page.getByText('Scheduled publication cancelled.')
    ).toBeVisible()
    await expect(planned(page)).toBeHidden()
    const history = page.getByRole('region', { name: 'History' })
    await expect(history.getByRole('listitem').first()).toContainText(
        'cancelled its publication on'
    )
})

test('scheduling works with the keyboard on a small screen', async ({
    page
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await logIn(page, accounts.editor)
    const name = uniqueName()
    await writeDraft(page, name)

    await page.getByRole('button', { name: 'Schedule' }).focus()
    await page.keyboard.press('Enter')
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Date and time').fill(noonIn(10))
    for (const element of [dialog, page.locator('html')]) {
        expect(
            await element.evaluate(
                ({ scrollWidth, clientWidth }) => scrollWidth - clientWidth
            )
        ).toBeLessThanOrEqual(0)
    }
    await dialog.getByRole('button', { name: 'Schedule' }).focus()
    await page.keyboard.press('Enter')
    await expect(planned(page)).toBeVisible()

    await page.goto(`/dashboard?scheduled=1&search=${name}`)
    expect(
        await page
            .locator('html')
            .evaluate(
                ({ scrollWidth, clientWidth }) => scrollWidth - clientWidth
            )
    ).toBeLessThanOrEqual(0)

    // The placeholders of the list take as much room as the profile and its date.
    const row = page.locator('main ul > li')
    const before = await row.boundingBox()
    let answer = () => {}
    const waiting = new Promise<void>(resolve => (answer = resolve))
    await page.route(/dashboard/, async route => {
        await waiting
        await route.continue()
    })
    await page.getByRole('button', { name: 'Search' }).click()
    await expect(page.locator('main ul[aria-hidden]')).toBeVisible()
    expect((await row.boundingBox())?.height).toBeCloseTo(
        before?.height ?? 0,
        0
    )
    answer()
})
