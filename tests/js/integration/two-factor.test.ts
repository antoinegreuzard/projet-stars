import { describe, expect, test } from 'vitest'
import { nextTick } from 'vue'
import { twoFactor, user } from '../support/data'
import {
    click,
    find,
    openPage,
    path,
    requests,
    serverAnswers,
    submit,
    text,
    type
} from '../support/page'

const section = () => find('section')
const value = (selector: string) => find<HTMLInputElement>(selector).value

const openAccount = (values: Parameters<typeof twoFactor>[0] = {}) =>
    openPage('Profile/Edit', {
        user: user(),
        tokens: [],
        twoFactor: twoFactor(values),
        auth: { user: user() }
    })

test('signing in asks for a code and forgets a refused one', async () => {
    await openPage('Auth/TwoFactorChallenge')
    serverAnswers(() => ({ props: { errors: { code: 'Not correct.' } } }))
    await type('#code', '123456')
    await submit()
    expect(path(requests[0])).toBe('/two-factor-challenge')
    expect(requests[0].data).toEqual({ code: '123456' })
    expect(value('#code')).toBe('')
    expect(find('#code-error').textContent).toContain('Not correct.')
})

describe('the account page', () => {
    test('turns it on with the password, then a code of the app', async () => {
        await openAccount()
        await click('Turn on', section())
        expect(document.querySelector('#two_factor_code')).toBeNull()
        serverAnswers(() => ({
            props: {
                twoFactor: twoFactor({
                    setup: { key: 'ABCDEFGH', qr_code: 'data:image/svg+xml,' }
                })
            }
        }))
        await type('#two_factor_password', 'secret')
        await submit('dialog[open] form')
        expect(requests[0].method).toBe('post')
        expect(path(requests[0])).toBe('/profile/two-factor')
        expect(requests[0].data).toMatchObject({ current_password: 'secret' })
        expect(document.querySelector('dialog[open]')).toBeNull()
        expect(section().textContent).toContain('ABCD EFGH')

        serverAnswers(() => ({
            props: {
                twoFactor: twoFactor({
                    enabled: true,
                    recovery_codes_left: 8,
                    recovery_codes: ['aaaa-bbbb', 'cccc-dddd']
                })
            }
        }))
        await type('#two_factor_setup_code', '123456')
        await submit('section form')
        expect(requests[1].method).toBe('put')
        expect(requests[1].data).toEqual({ code: '123456' })
        expect(text()).toContain('aaaa-bbbb')
        expect(text()).toContain('Recovery codes left: 8.')
    })

    test('says that a setup has expired', async () => {
        await openAccount({
            setup: { key: 'ABCDEFGH', qr_code: 'data:image/svg+xml,' }
        })
        serverAnswers(() => ({
            props: { twoFactor: twoFactor(), errors: { code: 'Expired.' } }
        }))
        await type('#two_factor_setup_code', '123456')
        await submit('section form')
        expect(find('section [role=alert]').textContent).toContain('Expired.')
    })

    test('does not let an editor turn it off', async () => {
        await openAccount({ enabled: true, required: true })
        expect(section().textContent).toContain('it cannot be turned off')
        expect(section().textContent).toContain('Replace the app')
        expect(
            [...section().querySelectorAll('button')].map(button =>
                button.textContent?.trim()
            )
        ).not.toContain('Turn off')
    })

    test('gives up a setup', async () => {
        await openAccount({
            setup: { key: 'ABCDEFGH', qr_code: 'data:image/svg+xml,' }
        })
        await click('Cancel', find('section form'))
        expect(requests[0].method).toBe('delete')
        expect(path(requests[0])).toBe('/profile/two-factor/setup')
    })

    test.each([
        ['Replace the app', 'post', '/profile/two-factor'],
        [
            'Get new recovery codes',
            'post',
            '/profile/two-factor/recovery-codes'
        ],
        ['Turn off', 'delete', '/profile/two-factor']
    ])('"%s" asks for the password and a code', async (button, method, url) => {
        await openAccount({ enabled: true, recovery_codes_left: 3 })
        await click(button, section())
        await nextTick()
        serverAnswers(() => ({ props: { errors: { code: 'Not correct.' } } }))
        await type('#two_factor_password', 'secret')
        await type('#two_factor_code', '123456')
        await submit('dialog[open] form')
        expect(requests[0].method).toBe(method)
        expect(path(requests[0])).toBe(url)
        expect(requests[0].data).toEqual({
            current_password: 'secret',
            code: '123456'
        })
        // It stays open to try again, without what was typed.
        expect(find('dialog[open]').textContent).toContain('Not correct.')
        expect(value('#two_factor_password')).toBe('')
    })
})
