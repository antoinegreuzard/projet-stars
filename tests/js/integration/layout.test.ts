import { expect, test } from 'vitest'
import { demo, user } from '../support/data'
import {
    click,
    control,
    find,
    openPage,
    path,
    requests,
    text
} from '../support/page'

const menu = () => find('nav[aria-label]').textContent

test('the menu depends on who is there', async () => {
    await openPage('Error', { status: 404 })
    expect(menu()).toMatch(/Log in.*Sign up/)
    await openPage('Error', { status: 404, demo })
    expect(menu()).not.toContain('Sign up')
    await openPage('Error', { status: 404, auth: { user: user() } })
    expect(menu()).toMatch(/Dashboard.*Account.*Log out/)
})

test('a missing page and a forbidden page say why', async () => {
    await openPage('Error', { status: 404 })
    expect(find('h1').textContent).toBe('This page does not exist')
    control('Browse the stars')
    await openPage('Error', { status: 403 })
    expect(find('h1').textContent).toBe('You cannot open this page')
})

test('a success is announced', async () => {
    await openPage('Error', { status: 404, success: 'Draft saved.' })
    expect(find('[role=status]').textContent).toContain('Draft saved.')
})

test('the other language is one click away', async () => {
    await openPage('Error', { status: 404 })
    await click('Français')
    expect(requests[0].method).toBe('put')
    expect(path(requests[0])).toBe('/language')
    expect(requests[0].data).toEqual({ language: 'fr' })

    await openPage('Error', { status: 404, language: 'fr' })
    expect(text()).toContain('Cette page n’existe pas')
    control('English')
})
