import { expect, type Page, test } from '@playwright/test'

/** The names that the page gives to search engines. */
const described = (page: Page) =>
    page
        .locator('script[type="application/ld+json"]')
        .evaluateAll(scripts =>
            scripts.map(
                script => JSON.parse(script.textContent ?? '').mainEntity.name
            )
        )

test('the structured data follow the visitor from page to page', async ({
    page
}) => {
    await page.goto('/stars/nora-valmont')
    await expect.poll(() => described(page)).toEqual(['Nora Valmont'])

    const other = page.locator('section').getByRole('link').first()
    const name = (await other.getAttribute('aria-label')) ?? ''
    await other.click()
    await expect(page.locator('article h1')).not.toHaveText(/Valmont/)
    await expect.poll(() => described(page)).toEqual([name])

    await page.goBack()
    await expect(page.locator('article h1')).toHaveText(/Valmont/)
    await expect.poll(() => described(page)).toEqual(['Nora Valmont'])

    await page.locator('header a').first().click()
    await expect(page.getByRole('searchbox')).toBeVisible()
    await expect.poll(() => described(page)).toEqual([])
})

test('the structured data follow the language', async ({ page }) => {
    const text = () =>
        page.locator('script[type="application/ld+json"]').textContent()

    await page.goto('/stars/nora-valmont')
    const english = await text()
    await page.getByRole('button', { name: 'Français' }).click()
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr')
    await expect.poll(text).not.toBe(english)
})
