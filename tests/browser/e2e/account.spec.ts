import { expect, test } from '@playwright/test'
import { signUp } from '../site'

test('a visitor signs up, confirms their address, then leaves', async ({
    page
}) => {
    const { password } = await signUp(page)

    await page.getByRole('link', { name: 'Account' }).click()
    await page.getByRole('button', { name: 'Delete account' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Enter your password').fill(password)
    await dialog.getByRole('button', { name: 'Delete account' }).click()
    await expect(page.getByRole('link', { name: 'Log in' })).toBeVisible()
})
