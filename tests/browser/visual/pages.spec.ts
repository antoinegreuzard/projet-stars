import { expect, type Page, test } from '@playwright/test'

const compare = async (page: Page, name: string) => {
    await page.evaluate(async () => {
        const images = [...document.images]
        images.forEach(image => (image.loading = 'eager'))
        await Promise.all(images.map(image => image.decode()))
        await document.fonts.ready
    })
    await expect(page).toHaveScreenshot(`${name}.png`, {
        fullPage: true,
        // The dates are those of the last start of the demo.
        mask: [page.locator('time, main li a > .text-velvet-soft')],
        maxDiffPixelRatio: 0.002
    })
}

const phone = { width: 390, height: 844 }

for (const [name, path] of [
    ['catalogue', '/'],
    ['no-result', '/?search=zzzz'],
    ['search', '/?search=who'],
    ['profile', '/stars/nora-valmont'],
    ['profile-without-portrait', '/stars/rosa-iglesias'],
    ['login', '/login'],
    ['not-found', '/nowhere']
]) {
    test(`${name} looks the same`, async ({ page }) => {
        await page.goto(path)
        await compare(page, name)
        await page.setViewportSize(phone)
        await compare(page, `${name}-phone`)
    })
}

test.describe('in French', () => {
    test.use({ locale: 'fr-FR' })

    test('the catalogue looks the same', async ({ page }) => {
        await page.goto('/')
        await compare(page, 'catalogue-french')
    })
})

test('the dashboard and the form look the same', async ({ page }) => {
    await page.goto('/login')
    await page.getByRole('button', { name: 'Log in as an editor' }).click()
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(
        'All profiles'
    )
    await compare(page, 'dashboard')
    await page.goto('/dashboard/stars/clara-fontaine')
    await compare(page, 'form')
    await page.getByRole('button', { name: 'Delete' }).click()
    await expect(page.getByRole('dialog')).toBeVisible()
    await compare(page, 'form-delete')
})
