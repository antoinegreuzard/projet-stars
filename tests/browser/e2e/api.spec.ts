import { expect, test } from '@playwright/test'
import { accounts, uniqueName } from '../site'

test('a star published with the API appears on the site', async ({
    page,
    request
}) => {
    const name = uniqueName()
    const { token } = await (
        await request.post('/api/v1/tokens', {
            data: {
                email: accounts.editor,
                password: 'demo-password',
                device_name: 'Tests'
            }
        })
    ).json()
    const headers = { Authorization: `Bearer ${token}` }

    const created = await request.post('/api/v1/stars', {
        headers,
        data: { first_name: 'Alma', name, category: 'music' }
    })
    expect(created.status()).toBe(201)
    const { slug } = await created.json()
    expect((await page.goto(`/stars/${slug}`))?.status()).toBe(404)

    const published = await request.patch(`/api/v1/stars/${slug}/status`, {
        headers,
        data: { status: 'published' }
    })
    expect(published.ok()).toBe(true)
    await page.goto(`/stars/${slug}`)
    await expect(page.getByRole('heading', { level: 1 })).toContainText(name)

    await request.delete('/api/v1/tokens/current', { headers })
    const refused = await request.delete(`/api/v1/stars/${slug}`, {
        headers: { ...headers, Accept: 'application/json' }
    })
    expect(refused.status()).toBe(401)
})
