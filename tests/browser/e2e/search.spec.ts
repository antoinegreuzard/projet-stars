import { expect, type Page, test } from '@playwright/test'

const field = (page: Page) =>
    page.getByRole('searchbox', { name: 'Search by name or biography' })

test('a word of a biography finds a star with the keyboard, on a phone', async ({
    page
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await page.goto('/')
    await field(page).focus()
    await page.keyboard.type('humoriste')

    // The word only exists in French: the passage says so to screen readers.
    const passage = page.locator('main li p[lang=fr]')
    await expect(passage).toContainText('météo devenu humoriste')
    await expect(passage.locator('mark')).toHaveText('humoriste')
    await expect(page.getByText('1 star', { exact: true })).toBeVisible()
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= innerWidth
        )
    ).toBe(true)

    const link = page.getByRole('link', { name: 'Jonas Weber', exact: true })
    for (let i = 0; i < 20; i++) {
        if (await link.evaluate(node => node === document.activeElement)) break
        await page.keyboard.press('Tab')
    }
    await expect(link).toBeFocused()
    await page.keyboard.press('Enter')
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(
        /Jonas\s*Weber/
    )
})

test('the passage follows a change of language made on another page', async ({
    page
}) => {
    await page.goto('/?search=ferries')
    const passage = page.locator('main li', { has: page.locator('mark') })
    await expect(passage.locator('p[lang=en]').first()).toBeVisible()
    await page.getByRole('link', { name: 'Oscar Lindqvist' }).click()
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(
        /Oscar\s*Lindqvist/
    )
    await page.getByRole('button', { name: 'Français' }).click()
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr')

    await page.goBack()
    await expect(
        page
            .locator('main li')
            .filter({
                has: page.getByRole('link', { name: 'Oscar Lindqvist' })
            })
            .locator('p[lang=fr] mark')
    ).toBeVisible()
})

test('the passages do not move the page while the results load', async ({
    page
}) => {
    const height = () =>
        page.locator('main ul').evaluate(list => list.clientHeight)
    // Before the scripts, the placeholders already have the final height.
    let start = () => {}
    const waiting = new Promise<void>(resolve => (start = resolve))
    await page.route(/\.js$/, async route => {
        await waiting
        await route.continue()
    })
    await page.goto('/?search=who', { waitUntil: 'commit' })
    const placeholders = page.locator('.first-load .grid').last()
    await expect(placeholders).toBeVisible()
    await page.evaluate(() => document.fonts.ready)
    const first = await placeholders.evaluate(list => list.clientHeight)
    start()
    await expect(page.locator('main li mark').first()).toBeVisible()
    expect(Math.abs((await height()) - first)).toBeLessThanOrEqual(1)

    let answer = () => {}
    const pending = new Promise<void>(resolve => (answer = resolve))
    await page.route(/sort=newest/, async route => {
        await pending
        await route.continue()
    })
    const before = await height()
    await page.getByLabel('Sort').selectOption('newest')
    await expect(page.locator('main ul[aria-hidden]')).toBeVisible()
    expect(Math.abs((await height()) - before)).toBeLessThanOrEqual(1)
    answer()
    await expect(page.locator('main ul[aria-hidden]')).toBeHidden()
})
