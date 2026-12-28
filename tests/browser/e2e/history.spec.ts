import { expect, type Page, test } from '@playwright/test'
import { accounts, logIn, uniqueName, writeDraft } from '../site'

const first = 'Juggles with old lamps.\n\nNever drops one.'
const second = 'Juggles with new lamps.\n\nNever drops one.'

const save = async (page: Page, biography: string) => {
    await page.getByLabel('Biography in English').fill(biography)
    const saved = page.waitForResponse(
        response => response.request().method() === 'GET' && response.ok()
    )
    await page.getByRole('button', { name: 'Save changes' }).click()
    await saved
    await expect(page.getByText('Changes saved.')).toBeVisible()
}

const history = (page: Page) => page.getByRole('region', { name: 'History' })

test('an erased text is found again in the history', async ({ page }) => {
    await logIn(page, accounts.contributor)
    await writeDraft(page, uniqueName())
    await save(page, first)
    await save(page, second)
    await save(page, '')
    const changes = history(page).getByRole('button', {
        name: 'See what changed'
    })
    await expect(changes).toHaveCount(3)

    await changes.first().click()
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByText('Empty')).toBeVisible()
    await expect(dialog.locator('[data-version="before"]')).toHaveText(second, {
        useInnerText: true
    })
    await page.keyboard.press('Escape')
    await expect(dialog).toBeHidden()

    await changes.nth(1).click()
    await expect(dialog.getByRole('deletion')).toHaveText('old')
    await expect(dialog.getByRole('insertion')).toHaveText('new')
    // A screen reader says what the marks mean, and the copied text does not contain it.
    await expect(dialog.getByRole('deletion')).toMatchAriaSnapshot(
        '- deletion: "removed: old"'
    )
    const copied = await dialog
        .locator('[data-version="before"]')
        .evaluate(element => {
            getSelection()?.selectAllChildren(element)
            return getSelection()?.toString()
        })
    expect(copied?.trim()).toBe(first)
})

test('a portrait does not add a false change of biography', async ({
    page
}) => {
    await logIn(page, accounts.contributor)
    await writeDraft(page, uniqueName())
    await save(page, first)

    await page
        .getByLabel('Portrait')
        .setInputFiles('database/seeders/portraits/nora-valmont.webp')
    await page.getByRole('button', { name: 'Save changes' }).click()

    await expect(history(page).getByRole('listitem')).toHaveCount(3)
    await expect(history(page).getByRole('listitem').first()).toContainText(
        'changed the portrait (added)'
    )
})

test('the history works with the keyboard on a small screen', async ({
    page
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await logIn(page, accounts.contributor)
    await writeDraft(page, uniqueName())
    await save(page, `${'long'.repeat(60)} text`)
    await save(page, 'Many words. '.repeat(400))

    await history(page)
        .getByRole('button', { name: 'See what changed' })
        .first()
        .focus()
    await page.keyboard.press('Enter')
    const dialog = page.getByRole('dialog')
    await expect(dialog.getByText('Before')).toBeVisible()

    for (const element of [dialog, page.locator('html')]) {
        expect(
            await element.evaluate(
                ({ scrollWidth, clientWidth }) => scrollWidth - clientWidth
            )
        ).toBeLessThanOrEqual(0)
    }

    await expect(dialog.getByRole('button', { name: 'Close' })).toBeInViewport({
        ratio: 1
    })
    await dialog.getByRole('button', { name: 'Close' }).focus()
    await page.keyboard.press('Enter')
    await expect(dialog).toBeHidden()
    await expect(
        history(page).getByRole('button', { name: 'See what changed' }).first()
    ).toBeFocused()
})
