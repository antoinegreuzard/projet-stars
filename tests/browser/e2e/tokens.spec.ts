import { expect, test } from '@playwright/test'
import { accounts, logIn, uniqueName } from '../site'

test('a lost token is revoked from the account page', async ({
    page,
    request
}) => {
    const device = uniqueName()
    const { token } = await (
        await request.post('/api/v1/tokens', {
            data: {
                email: accounts.contributor,
                password: 'demo-password',
                device_name: device
            }
        })
    ).json()

    await logIn(page, accounts.contributor)
    await page.getByRole('link', { name: 'Account' }).click()
    await page.getByRole('button', { name: `Revoke ${device}` }).click()
    const dialog = page.getByRole('dialog')
    await expect(dialog).toContainText(device)
    await dialog.getByRole('button', { name: 'Revoke' }).click()
    await expect(page.getByText('Token revoked.')).toBeVisible()
    await expect(page.getByText(device)).toBeHidden()

    const refused = await request.delete('/api/v1/tokens/current', {
        headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json'
        }
    })
    expect(refused.status()).toBe(401)
})
