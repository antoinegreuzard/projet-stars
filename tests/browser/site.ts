import { expect, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { siteUrl } from './urls'

/** Created by the seeder, on every site of these tests. */
export const accounts = {
    editor: 'editor@example.com',
    contributor: 'contributor@example.com'
}

export const logIn = async (
    page: Page,
    email: string,
    password = 'demo-password'
) => {
    await page.goto('/login')
    await page.getByLabel('Email').fill(email)
    await page.getByLabel('Password').fill(password)
    await page
        .getByRole('main')
        .getByRole('button', { name: 'Log in', exact: true })
        .click()
    await expect(page).toHaveURL(/\/dashboard(\?|$)/)
}

/** Tests share the site, so each one writes a star that no other test knows. */
export const uniqueName = () =>
    `Test${randomUUID()
        .replaceAll('-', '')
        .slice(0, 12)
        .replace(/\d/g, digit => 'ghijklmnop'[Number(digit)])}`

export const writeDraft = async (page: Page, name: string) => {
    await page.goto('/dashboard/stars/create')
    await page.getByLabel('First name').fill('Alma')
    await page.getByLabel('Last name').fill(name)
    await page.getByRole('button', { name: 'Save draft' }).click()
    await expect(page.getByText('Draft saved.')).toBeVisible()

    return page.url()
}

/** Emails are written to the log of the site. */
const confirmationLink = async (email: string) => {
    const log = await readFile(
        'storage/framework/testing/browser-8101/logs/laravel.log',
        'utf8'
    )
    const message = log.slice(log.lastIndexOf(`To: ${email}`))

    return message.match(/http\S+\/verify-email\/[^\s")]+/)?.[0]
}

/** A new account, confirmed and signed in: a test may change it without disturbing the others. */
export const signUp = async (page: Page) => {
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

    return { email, password }
}
