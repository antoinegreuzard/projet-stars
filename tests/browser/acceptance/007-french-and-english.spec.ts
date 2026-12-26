import { expect, test } from '@playwright/test'

// Scenarios of specs/007-french-and-english/spec.md

test.describe('with a browser in French', () => {
    test.use({ locale: 'fr-FR' })

    test('US1.1 and US2.1: the site and the biographies are in French', async ({
        page
    }) => {
        await page.goto('/stars/nora-valmont')
        await expect(page.locator('html')).toHaveAttribute('lang', 'fr')
        await expect(page.getByText('Interprète des détectives')).toBeVisible()
    })

    test('US1.5: a refused form explains why in French', async ({ page }) => {
        await page.goto('/login')
        await page.getByLabel('E-mail').fill('nobody@example.com')
        await page.getByLabel('Mot de passe').fill('wrong')
        await page.getByRole('main').locator('[type=submit]').click()
        await expect(page.locator('#email-error')).toContainText(
            'Ces identifiants'
        )
    })
})

test.describe('with a browser in German', () => {
    test.use({ locale: 'de-DE' })

    test('US1.2: the site is in English', async ({ page }) => {
        await page.goto('/')
        await expect(page.locator('html')).toHaveAttribute('lang', 'en')
    })
})

test('US1.3 and US1.4: the language changes in place, and is remembered', async ({
    page
}) => {
    await page.goto('/login')
    await page.getByLabel('Email').fill('alma@example.com')
    await page.getByRole('button', { name: 'Français' }).click()
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr')
    await expect(page.locator('#email')).toHaveValue('alma@example.com')
    await page.goto('/')
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr')
})
