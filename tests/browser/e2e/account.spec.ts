import { expect, test } from '@playwright/test'
import { readFile } from 'node:fs/promises'
import { logIn, uniqueName } from '../site'
import { siteUrl } from '../urls'

/** Emails are written to the log of the site. */
const confirmationLink = async (email: string) => {
    const log = await readFile(
        'storage/framework/testing/browser-8101/logs/laravel.log',
        'utf8'
    )
    const message = log.slice(log.lastIndexOf(`To: ${email}`))

    return message.match(/http\S+\/verify-email\/[^\s")]+/)?.[0]
}

test('a visitor signs up, confirms their address, then leaves', async ({
    page
}) => {
    const email = `${uniqueName()}@example.com`.toLowerCase()
    const password = 'a-long-enough-password'

    await page.goto('/register')
    await page.getByLabel('Name').fill('Alma')
    await page.getByLabel('Email').fill(email)
    await page.getByLabel('Password', { exact: true }).fill(password)
    await page.getByLabel('Confirm password').fill(password)
    await page.getByRole('button', { name: 'Create account' }).click()
    await expect(page).not.toHaveURL(/register/)

    await expect.poll(() => confirmationLink(email)).toContain(siteUrl)
    await page.goto((await confirmationLink(email)) as string)
    await logIn(page, email, password)
    await expect(
        page.getByRole('heading', { name: 'Your profiles' })
    ).toBeVisible()

    await page.getByRole('link', { name: 'Account' }).click()
    await page.getByRole('button', { name: 'Delete account' }).click()
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Enter your password').fill(password)
    await dialog.getByRole('button', { name: 'Delete account' }).click()
    await expect(page.getByRole('link', { name: 'Log in' })).toBeVisible()
})
