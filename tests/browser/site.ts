import { expect, type Page } from '@playwright/test'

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
    `Test${Math.random()
        .toString(36)
        .replace(/[^a-z]/g, '')}`

export const writeDraft = async (page: Page, name: string) => {
    await page.goto('/dashboard/stars/create')
    await page.getByLabel('First name').fill('Alma')
    await page.getByLabel('Last name').fill(name)
    await page.getByRole('button', { name: 'Save draft' }).click()
    await expect(page.getByText('Draft saved.')).toBeVisible()

    return page.url()
}
