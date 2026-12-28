import { expect, test } from '@playwright/test'

test('the server is up', async ({ request }) => {
    expect((await request.get('/up')).status()).toBe(200)
})

test('the catalogue is drawn without any error', async ({ page }) => {
    const errors: string[] = []
    page.on('pageerror', error => errors.push(error.message))
    page.on('response', answer => {
        if (answer.status() >= 400) errors.push(answer.url())
    })
    await page.goto('/')
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
    await expect(page.locator('main ul a').first()).toBeVisible()
    expect(errors).toEqual([])
})

test('a profile opens from the catalogue', async ({ page }) => {
    await page.goto('/')
    await page.locator('main ul a').first().click()
    await expect(page).toHaveURL(/\/stars\/.+/)
    await expect(page.locator('article h1')).toBeVisible()
})

test('the login page opens', async ({ page }) => {
    await page.goto('/login')
    await expect(page.getByLabel('Password')).toBeVisible()
})

test('the API and its documentation answer', async ({ request }) => {
    const stars = await request.get('/api/v1/stars?per_page=1')
    expect((await stars.json()).data).toHaveLength(1)
    expect((await request.get('/api/documentation')).ok()).toBe(true)
})

test('the security policy blocks nothing that the pages need', async ({
    page
}) => {
    const errors: string[] = []
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text())
    })
    for (const path of ['/', '/stars/nora-valmont', '/login']) {
        await page.goto(path, { waitUntil: 'networkidle' })
    }
    await page.goto('/api/documentation')
    await expect(
        page.getByText('Browse and manage star profiles.')
    ).toBeVisible()
    expect(errors).toEqual([])
})
