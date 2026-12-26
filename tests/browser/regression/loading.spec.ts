import { expect, test } from '@playwright/test'
import { accounts, logIn, uniqueName, writeDraft } from '../site'

// https://github.com/antoinegreuzard/projet-stars/pull/921
test('the page is not blank while the scripts load', async ({ page }) => {
    await page.route(/\.js$/, () => {})
    await page.goto('/', { waitUntil: 'commit' })
    await expect(page.locator('.first-load .skeleton').first()).toBeVisible()
})

// https://github.com/antoinegreuzard/projet-stars/pull/921
test('a long name keeps the height of its row while the list loads', async ({
    page
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await logIn(page, accounts.contributor)
    const name = uniqueName()
    await writeDraft(page, `${name} ${'de la Tour '.repeat(8)}`)
    await page.goto(`/dashboard?search=${name}`)
    const row = page.locator('main ul > li')
    await expect(row).toHaveCount(1)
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
    await expect(page.locator('main ul[aria-hidden]')).toBeHidden()
})
