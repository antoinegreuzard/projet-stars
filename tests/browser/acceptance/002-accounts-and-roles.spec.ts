import { expect, test } from '@playwright/test'
import { accounts, logIn, uniqueName } from '../site'

// Scenarios of specs/002-accounts-and-roles/spec.md

test('US1.5: a lost password gets the same answer with or without an account', async ({
    page
}) => {
    const answers = []
    for (const email of [
        `${uniqueName()}@example.com`,
        `${uniqueName()}@example.com`,
        accounts.contributor
    ]) {
        await page.goto('/forgot-password')
        await page.getByLabel('Email').fill(email)
        await page.getByRole('button', { name: 'Send the link' }).click()
        answers.push(await page.getByRole('status').textContent())
    }
    expect(new Set(answers).size).toBe(1)
})

test('FR-003: the dashboard asks visitors to log in', async ({ page }) => {
    await page.goto('/dashboard')
    await expect(page).toHaveURL(/\/login$/)
})

test('FR-004: deleting an account needs its password', async ({ page }) => {
    await logIn(page, accounts.contributor)
    await page.goto('/profile')
    await page.getByRole('button', { name: 'Delete account' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Enter your password').fill('wrong')
    await dialog.getByRole('button', { name: 'Delete account' }).click()
    await expect(dialog.getByText('The password is incorrect.')).toBeVisible()
})

test('FR-004: changing the address needs the current password', async ({
    page
}) => {
    await logIn(page, accounts.contributor)
    await page.goto('/profile')
    const details = page.locator('form', { hasText: 'Your details' })
    await expect(details.getByLabel('Current password')).toBeHidden()
    await details.getByLabel('Email').fill(`${uniqueName()}@example.com`)
    await details.getByLabel('Current password').fill('wrong')
    await details.getByRole('button', { name: 'Save details' }).click()
    await expect(details.getByText('The password is incorrect.')).toBeVisible()
})
