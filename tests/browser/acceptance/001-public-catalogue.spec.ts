import { expect, test } from '@playwright/test'

// Scenarios of specs/001-public-catalogue/spec.md

test('US1.1: only published profiles are listed', async ({ page }) => {
    await page.goto('/?search=raman')
    await expect(page.getByText('No star matches this search.')).toBeVisible()
})

test('US1.2: every word matches, in any order', async ({ page }) => {
    await page.goto('/')
    await page.getByRole('searchbox').fill('tanaka mei')
    await expect(page.getByText('1 star', { exact: true })).toBeVisible()
    await expect(
        page.getByRole('link', { name: 'Mei Tanaka-Roux' })
    ).toBeVisible()
})

test('US1.3 and US1.4: a category adds to the search, and the address keeps both', async ({
    context,
    page
}) => {
    await page.goto('/?search=o')
    await page.getByText('Music', { exact: true }).click()
    await expect(page).toHaveURL(/category=music&search=o/)
    await expect(page.getByRole('link', { name: 'Kofi Mensah' })).toBeHidden()

    const elsewhere = await context.newPage()
    await elsewhere.goto(page.url())
    await expect(elsewhere.getByRole('radio', { name: 'Music' })).toBeChecked()
    await expect(
        elsewhere.getByRole('link', { name: 'Idris Okonjo' })
    ).toBeVisible()
    await expect(
        elsewhere.getByRole('link', { name: 'Kofi Mensah' })
    ).toBeHidden()
})

test('US1.5: an empty list offers to clear the search', async ({ page }) => {
    await page.goto('/?search=nobody')
    await page.getByRole('button', { name: 'Show everyone' }).click()
    await expect(page).toHaveURL(/\/$/)
    await expect(page.getByRole('link', { name: 'Amara Diallo' })).toBeVisible()
})

test('US2.1 and US2.2: a profile shows its details, or its initials without a portrait', async ({
    page
}) => {
    await page.goto('/stars/nora-valmont')
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(
        /Nora\s*Valmont/
    )
    await expect(page.getByText('The Night Ferry')).toBeVisible()
    await expect(
        page.getByRole('img', { name: 'Nora Valmont' }).first()
    ).toBeVisible()
    const related = page.locator('section', { hasText: 'More in film' })
    await expect(related.getByRole('link').first()).toBeVisible()
    expect(await related.getByRole('link').count()).toBeLessThanOrEqual(4)

    await page.goto('/stars/rosa-iglesias')
    await expect(page.getByText('RI', { exact: true })).toBeVisible()
})

test('US2.3: an unknown address offers a way back', async ({ page }) => {
    const answer = await page.goto('/stars/nobody')
    expect(answer?.status()).toBe(404)
    await page.getByRole('link', { name: 'Browse the stars' }).click()
    await expect(page).toHaveURL(/\/$/)
})

test('SC-003: the catalogue works on a phone, with the keyboard only', async ({
    page
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await page.goto('/')
    await expect(page.getByRole('searchbox')).toBeVisible()
    const width = await page.evaluate(
        () => document.documentElement.scrollWidth
    )
    expect(width).toBe(390)

    await page.keyboard.press('Tab')
    await expect(
        page.getByRole('link', { name: 'Skip to content' })
    ).toBeFocused()
    await page.getByRole('searchbox').focus()
    await page.keyboard.type('nora')
    await expect(page.getByText('1 star', { exact: true })).toBeVisible()
    const link = page.getByRole('link', { name: 'Nora Valmont' })
    for (let i = 0; i < 5; i++) {
        if (await link.evaluate(a => a === document.activeElement)) break
        await page.keyboard.press('Tab')
    }
    await page.keyboard.press('Enter')
    await expect(page).toHaveURL(/\/stars\/nora-valmont$/)
})
