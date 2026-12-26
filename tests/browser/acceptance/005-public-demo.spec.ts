import { expect, test } from '@playwright/test'
import { demoUrl } from '../urls'

// Scenarios of specs/005-public-demo/spec.md

test.use({ baseURL: demoUrl })

test('US1.1 and SC-002: the dashboard is two clicks away', async ({ page }) => {
    await page.goto('/')
    await page.getByRole('link', { name: 'Log in' }).click()
    await page.getByRole('button', { name: 'Log in as an editor' }).click()
    await expect(
        page.getByRole('heading', { name: 'All profiles' })
    ).toBeVisible()
})

test('US2: accounts and portraits cannot be changed', async ({ page }) => {
    expect((await page.goto('/register'))?.status()).toBe(403)
    await page.goto('/login')
    await page.getByRole('button', { name: 'Log in as a contributor' }).click()
    await page.getByRole('link', { name: 'Account' }).click()
    await expect(page.getByLabel('Current password')).toBeDisabled()
    await page.goto('/dashboard/stars/create')
    await expect(page.getByLabel('Portrait')).toBeHidden()
})
