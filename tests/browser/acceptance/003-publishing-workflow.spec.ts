import { expect, test } from '@playwright/test'
import { accounts, logIn, uniqueName, writeDraft } from '../site'

// Scenarios of specs/003-publishing-workflow and specs/006-review-comments

test('003 US1: an author submits a draft, takes it back and edits it again', async ({
    page
}) => {
    await logIn(page, accounts.contributor)
    await writeDraft(page, uniqueName())
    await expect(page.getByRole('button', { name: 'Publish' })).toBeHidden()

    await page.getByRole('button', { name: 'Send for review' }).click()
    await expect(page.getByLabel('Last name')).toBeDisabled()

    await page.getByRole('button', { name: 'Return to draft' }).click()
    await expect(page.getByLabel('Last name')).toBeEnabled()
})

test('003 US1.4: the draft of someone else stays closed', async ({
    browser,
    page
}) => {
    await logIn(page, accounts.editor)
    const form = await writeDraft(page, uniqueName())

    const other = await (await browser.newContext()).newPage()
    await logIn(other, accounts.contributor)
    expect((await other.goto(form))?.status()).toBe(403)
})

test('003 US2.1: an editor sees every profile and filters by status', async ({
    page
}) => {
    await logIn(page, accounts.editor)
    await page
        .getByRole('navigation', { name: 'Status' })
        .getByRole('link', { name: /In review/ })
        .click()
    await expect(page).toHaveURL(/status=in_review/)
    await expect(page.getByRole('link', { name: /Priya Raman/ })).toBeVisible()
    await expect(page.getByRole('link', { name: /Nora Valmont/ })).toBeHidden()
})

test('003 US3: the history shows real changes only', async ({ page }) => {
    await logIn(page, accounts.contributor)
    await writeDraft(page, uniqueName())
    const history = page.locator('section', { hasText: 'History' })
    await page.getByRole('button', { name: 'Save changes' }).click()
    await expect(page.getByText('Changes saved.')).toBeVisible()
    await expect(history.getByRole('listitem')).toHaveCount(1)

    await page.getByLabel('Category').selectOption('music')
    await page.getByRole('button', { name: 'Save changes' }).click()
    await expect(history.getByRole('listitem')).toHaveCount(2)
    await expect(history.getByRole('listitem').first()).toContainText(
        /Sacha Contributor\s+changed the category/
    )
})

test('006 US1: the author reads why their profile came back', async ({
    browser,
    page: author
}) => {
    await logIn(author, accounts.contributor)
    const form = await writeDraft(author, uniqueName())
    await author.getByRole('button', { name: 'Send for review' }).click()
    await expect(author.getByText('Sent for review.')).toBeVisible()

    const editor = await (await browser.newContext()).newPage()
    await logIn(editor, accounts.editor)
    await editor.goto(form)
    await editor.getByRole('button', { name: 'Return to draft' }).click()
    const dialog = editor.getByRole('dialog')
    await dialog.getByLabel('Comment for the author').fill('Add a date.')
    await dialog.getByRole('button', { name: 'Return to draft' }).click()
    await expect(editor.getByText('Moved back to drafts.')).toBeVisible()

    await author.goto(form)
    const comment = author.getByRole('region', {
        name: 'Comment from Camille Editor'
    })
    await expect(comment).toContainText('Add a date.')
    await expect(comment).toBeInViewport()
})
