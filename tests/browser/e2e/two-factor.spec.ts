import { expect, type Page, test } from '@playwright/test'
import { createHmac } from 'node:crypto'
import { signUp } from '../site'

/** What an authenticator app shows, now or some steps of 30 seconds away. */
const appCode = (key: string, steps = 0) => {
    const bits = [...key]
        .map(letter =>
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
                .indexOf(letter)
                .toString(2)
                .padStart(5, '0')
        )
        .join('')
    const secret = Buffer.from(
        (bits.match(/.{8}/g) ?? []).map(byte => parseInt(byte, 2))
    )
    const step = Buffer.alloc(8)
    step.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000) + steps))
    const hash = createHmac('sha1', secret).update(step).digest()
    const number = hash.readUInt32BE(hash[19] & 15) & 0x7fffffff

    return String(number % 1_000_000).padStart(6, '0')
}

const enterPassword = async (page: Page, email: string, password: string) => {
    await page.goto('/login')
    await page.getByLabel('Email').fill(email)
    await page.getByLabel('Password').fill(password)
    await page.getByLabel('Password').press('Enter')
    await expect(page).toHaveURL(/two-factor-challenge/)
}

test('a protected account opens with a code of the app or a recovery code', async ({
    page,
    request
}) => {
    await page.setViewportSize({ width: 390, height: 844 })
    const { email, password } = await signUp(page)

    // With the keyboard only.
    await page.goto('/profile')
    await page.getByRole('button', { name: 'Turn on' }).press('Enter')
    const dialog = page.getByRole('dialog')
    await dialog.getByLabel('Current password').fill(password)
    await dialog.getByLabel('Current password').press('Enter')
    const image = page.getByRole('img', { name: 'QR code' })
    await expect(image).toBeVisible()
    expect(
        await image.evaluate((node: HTMLImageElement) => node.naturalWidth)
    ).toBeGreaterThan(0)
    const key = (await page.locator('code').innerText()).replace(/\s/g, '')
    await page.getByLabel('Code shown by the app').fill(appCode(key))
    await page.getByLabel('Code shown by the app').press('Enter')

    const codes = page.locator('section li', { hasText: /^\s*\w{4}-/ })
    await expect(codes).toHaveCount(8)
    const recoveryCode = await codes.first().innerText()
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth
        )
    ).toBe(true)
    await page.reload()
    await expect(page.getByText('Recovery codes left: 8.')).toBeVisible()
    await expect(codes).toHaveCount(0)

    // The code of the setup is used up: the next one is accepted early.
    await page.context().clearCookies()
    await enterPassword(page, email, password)
    await page.getByLabel('Code').fill(appCode(key, 1))
    await page.getByLabel('Code').press('Enter')
    await expect(page).toHaveURL(/dashboard/)

    await page.context().clearCookies()
    await enterPassword(page, email, password)
    await page.getByLabel('Code').fill(recoveryCode)
    await page.getByLabel('Code').press('Enter')
    await expect(page.getByText('Codes left: 7.')).toBeVisible()

    const refused = await request.post('/api/v1/tokens', {
        data: { email, password, device_name: 'Tests' }
    })
    expect(refused.status()).toBe(422)
    expect((await refused.json()).errors).toHaveProperty('code')
})
