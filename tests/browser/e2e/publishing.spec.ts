import { expect, test } from '@playwright/test'
import { accounts, logIn, uniqueName, writeDraft } from '../site'

test('a profile goes from its author to the catalogue, then away', async ({
    browser,
    page: author
}) => {
    const name = uniqueName()
    const editor = await (await browser.newContext()).newPage()
    const visitor = await (await browser.newContext()).newPage()

    await logIn(author, accounts.contributor)
    const form = await writeDraft(author, name)
    await author
        .getByLabel('Portrait')
        .setInputFiles('database/seeders/portraits/nora-valmont.webp')
    await author.getByLabel('Biography in English').fill('Juggles with lamps.')
    await author.getByRole('button', { name: 'Save changes' }).click()
    await expect(author.getByText('Changes saved.')).toBeVisible()
    await author.getByRole('button', { name: 'Send for review' }).click()
    await expect(author.getByText('Sent for review.')).toBeVisible()

    await logIn(editor, accounts.editor)
    await editor.goto(form)
    await editor.getByRole('button', { name: 'Publish' }).click()
    await expect(editor.getByText('Published.')).toBeVisible()

    await visitor.goto('/')
    await visitor.getByRole('searchbox').fill(`${name} alma`)
    await visitor.getByRole('link', { name: `Alma ${name}` }).click()
    await expect(visitor.getByText('Juggles with lamps.')).toBeVisible()
    const portrait = visitor.getByRole('img', { name: `Alma ${name}` })
    await expect(portrait).toHaveJSProperty('complete', true)
    await expect(portrait).not.toHaveJSProperty('naturalWidth', 0)

    await editor.getByRole('button', { name: 'Delete' }).click()
    await editor
        .getByRole('dialog')
        .getByRole('button', { name: 'Delete' })
        .click()
    await expect(editor.getByText(`Alma ${name} deleted.`)).toBeVisible()
    expect((await visitor.reload())?.status()).toBe(404)
})
