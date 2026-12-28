import { describe, expect, test } from 'vitest'
import { nextTick } from 'vue'
import { demo, twoFactor, user } from '../support/data'
import {
    click,
    control,
    find,
    openPage,
    path,
    requests,
    serverAnswers,
    submit,
    text,
    type
} from '../support/page'

const value = (selector: string) => find<HTMLInputElement>(selector).value

const refuse = (errors: Record<string, string>) =>
    serverAnswers(() => ({ props: { errors } }))

describe('logging in', () => {
    test('forgets the password when it is refused', async () => {
        await openPage('Auth/Login', { canResetPassword: true })
        refuse({ email: 'Unknown.' })
        await type('#email', 'sacha@example.com')
        await type('#password', 'secret')
        find('[type=checkbox]').click()
        await submit()
        expect(path(requests[0])).toBe('/login')
        expect(requests[0].data).toEqual({
            email: 'sacha@example.com',
            password: 'secret',
            remember: true
        })
        expect(value('#password')).toBe('')
        expect(value('#email')).toBe('sacha@example.com')
        control('I forgot my password')
    })

    test.each([
        ['Log in as an editor', 'editor@example.com'],
        ['Log in as a contributor', 'contributor@example.com']
    ])('on the demo, "%s" takes one click', async (button, email) => {
        await openPage('Auth/Login', { demo, canResetPassword: true })
        expect(text()).not.toContain('I forgot my password')
        await click(button)
        expect(requests[0].data).toMatchObject({
            email,
            password: 'demo-password'
        })
    })
})

test('signing up forgets the passwords when they are refused', async () => {
    await openPage('Auth/Register')
    refuse({ password: 'Too short.' })
    await type('#name', 'Sacha')
    await type('#email', 'sacha@example.com')
    await type('#password', 'secret')
    await type('#password_confirmation', 'secret')
    await submit()
    expect(path(requests[0])).toBe('/register')
    expect(requests[0].data).toMatchObject({
        name: 'Sacha',
        password_confirmation: 'secret'
    })
    expect(value('#password')).toBe('')
})

test('a forgotten password asks for a link', async () => {
    await openPage('Auth/ForgotPassword', { status: 'Sent.' })
    expect(find('[role=status]').textContent).toContain('Sent.')
    await type('#email', 'sacha@example.com')
    await submit()
    expect(path(requests[0])).toBe('/forgot-password')
    expect(requests[0].data).toEqual({ email: 'sacha@example.com' })
})

test('a new password is sent with the token of the link', async () => {
    await openPage('Auth/ResetPassword', {
        email: 'sacha@example.com',
        token: 'abc'
    })
    refuse({ email: 'Expired.' })
    await type('#email', 'sacha@example.org')
    await type('#password', 'secret')
    await type('#password_confirmation', 'secret')
    await submit()
    expect(path(requests[0])).toBe('/reset-password')
    expect(requests[0].data).toMatchObject({
        token: 'abc',
        email: 'sacha@example.org'
    })
    expect(value('#password')).toBe('')
})

test('a protected page asks for the password again', async () => {
    await openPage('Auth/ConfirmPassword')
    refuse({ password: 'Wrong.' })
    await type('#password', 'secret')
    await submit()
    expect(path(requests[0])).toBe('/confirm-password')
    expect(find('#password-error').textContent).toContain('Wrong.')
})

test('a new link can be sent to confirm an address', async () => {
    await openPage('Auth/VerifyEmail', { auth: { user: user() } })
    expect(document.querySelector('[role=status]')).toBeNull()
    serverAnswers(() => ({ props: { status: 'verification-link-sent' } }))
    await submit()
    expect(path(requests[0])).toBe('/email/verification-notification')
    expect(find('[role=status]').textContent).toContain(
        'We sent you a new link'
    )
})

describe('the account page', () => {
    const account = {
        user: user(),
        tokens: [],
        twoFactor: twoFactor(),
        auth: { user: user() }
    }

    test('saves a new name without the password', async () => {
        await openPage('Profile/Edit', account)
        await type('#name', 'Sam')
        expect(document.querySelector('#details_current_password')).toBeNull()
        await submit('fieldset form')
        expect(requests[0].method).toBe('patch')
        expect(requests[0].data).toMatchObject({ name: 'Sam' })
    })

    test('asks for the password before changing the address', async () => {
        await openPage('Profile/Edit', account)
        refuse({ current_password: 'Wrong.' })
        await type('#email', 'sam@example.com')
        await type('#details_current_password', 'secret')
        await submit('fieldset form')
        expect(requests[0].data).toMatchObject({
            email: 'sam@example.com',
            current_password: 'secret'
        })
        expect(value('#email')).toBe('sam@example.com')
        expect(value('#details_current_password')).toBe('')
        expect(find('#details_current_password-error').textContent).toContain(
            'Wrong.'
        )
    })

    test('empties the fields once the password is changed', async () => {
        await openPage('Profile/Edit', account)
        await type('#current_password', 'old')
        await type('#password', 'new')
        await type('#password_confirmation', 'new')
        await submit('fieldset form + form')
        expect(requests[0].method).toBe('put')
        expect(value('#current_password')).toBe('')
    })

    test('keeps the current password when the new one is refused', async () => {
        await openPage('Profile/Edit', account)
        refuse({ password: 'Too short.' })
        await type('#current_password', 'old')
        await type('#password', 'new')
        await submit('fieldset form + form')
        expect(value('#current_password')).toBe('old')
        expect(value('#password')).toBe('')
        expect(text()).toContain('Too short.')
    })

    test('asks for the password before deleting the account', async () => {
        await openPage('Profile/Edit', account)
        await click('Delete account', find('section:last-of-type'))
        refuse({ password: 'Wrong.' })
        await type('#delete_password', 'secret')
        await submit('dialog[open] form')
        expect(requests[0].method).toBe('delete')
        expect(requests[0].data).toEqual({ password: 'secret' })
        expect(value('#delete_password')).toBe('')
    })

    test('lists the API tokens and revokes one of them', async () => {
        const token = {
            id: 4,
            name: 'Old laptop',
            created_at: '2026-03-01T10:00:00.000000Z',
            last_used_at: null,
            expires_at: null
        }
        await openPage('Profile/Edit', {
            ...account,
            tokens: [
                {
                    ...token,
                    id: 5,
                    name: 'Phone',
                    last_used_at: '2026-03-05T10:00:00.000000Z',
                    expires_at: '2027-03-01T10:00:00.000000Z'
                },
                token
            ]
        })
        const [phone, laptop] = document.querySelectorAll('section li')
        expect(phone.textContent).toContain('Last used on 5 Mar 2026')
        expect(phone.textContent).toContain('Expires on 1 Mar 2027')
        expect(laptop.textContent).toContain('Never used')
        expect(laptop.textContent).toContain('Never expires')

        serverAnswers(() => ({ props: { tokens: [] } }))
        find('[aria-label="Revoke Old laptop"]').click()
        await nextTick()
        expect(find('dialog[open]').textContent).toContain('“Old laptop”')
        expect(requests).toHaveLength(0)
        await submit('dialog[open] form')
        expect(requests[0].method).toBe('delete')
        expect(path(requests[0])).toBe('/profile/tokens/4')
        expect(document.querySelector('dialog[open]')).toBeNull()
        expect(text()).toContain('You have no API token.')
    })

    test('is read-only on the demo', async () => {
        await openPage('Profile/Edit', { ...account, demo })
        expect(find<HTMLFieldSetElement>('fieldset').disabled).toBe(true)
        expect(text()).toContain('The demo accounts are shared')
        expect(text()).not.toContain('API tokens')
        expect(text()).not.toContain('Two-factor')
    })
})
