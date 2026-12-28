import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import PageLinks from '@/Components/PageLinks.vue'
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { describe, expect, test, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { paginated, star } from '../support/data'
import { click, find, mount, submit, text, type } from '../support/page'

describe('AppButton', () => {
    test('is a button that does not submit by default', () => {
        mount(AppButton, {}, 'Save')
        expect(find('button').getAttribute('type')).toBe('button')
        expect(text()).toBe('Save')
    })

    test('is a link when it has an address', () => {
        mount(AppButton, { href: '/login', variant: 'danger' }, 'Log in')
        expect(find('a').getAttribute('href')).toBe('/login')
    })

    test('can be disabled', () => {
        mount(AppButton, { disabled: true })
        expect(find<HTMLButtonElement>('button').disabled).toBe(true)
    })
})

describe('FormField', () => {
    const props = { id: 'name', label: 'Name', modelValue: 'Nora' }

    test('ties the label to the field and reports what is typed', async () => {
        const update = vi.fn()
        mount(FormField, { ...props, 'onUpdate:modelValue': update })
        expect(find('label').getAttribute('for')).toBe('name')
        await type('#name', 'Rosa')
        expect(update).toHaveBeenCalledWith('Rosa')
    })

    test('describes the field with its hint', () => {
        mount(FormField, { ...props, hint: 'As on stage', multiline: true })
        expect(find('textarea').getAttribute('aria-describedby')).toBe(
            'name-hint'
        )
        expect(find('#name-hint').textContent).toContain('As on stage')
    })

    test('shows the error in place of the hint', () => {
        mount(FormField, { ...props, hint: 'As on stage', error: 'Required' })
        expect(find('#name').getAttribute('aria-invalid')).toBe('true')
        expect(find('#name').getAttribute('aria-describedby')).toBe(
            'name-error'
        )
        expect(text()).not.toContain('As on stage')
    })

    test('has no description without a hint or an error', () => {
        mount(FormField, props)
        expect(find('#name').hasAttribute('aria-describedby')).toBe(false)
    })

    test('can take the focus', () => {
        const field = ref<InstanceType<typeof FormField>>()
        mount(FormField, { ...props, ref: field })
        field.value?.focus()
        expect(document.activeElement).toBe(find('#name'))
    })
})

describe('ConfirmDialog', () => {
    test('opens, confirms and closes', async () => {
        const dialog = ref<InstanceType<typeof ConfirmDialog>>()
        const confirm = vi.fn()
        mount(
            ConfirmDialog,
            {
                ref: dialog,
                title: 'Sure?',
                confirm: 'Delete',
                onConfirm: confirm
            },
            'For good.'
        )
        await nextTick()
        const element = find<HTMLDialogElement>('dialog')

        dialog.value?.open()
        expect(element.open).toBe(true)
        await submit('form')
        expect(confirm).toHaveBeenCalledOnce()
        await click('Cancel')
        expect(element.open).toBe(false)

        dialog.value?.open()
        dialog.value?.close()
        expect(element.open).toBe(false)
    })
})

describe('PageLinks', () => {
    test('stays away when there is a single page', () => {
        mount(PageLinks, { page: paginated([]) })
        expect(document.querySelector('nav')).toBeNull()
    })

    test('links the pages that exist', () => {
        const meta = { current_page: 1, last_page: 2 }
        mount(PageLinks, {
            page: paginated([], meta, { next: '/?page=2' })
        })
        expect(text()).toContain('Page 1 of 2')
        expect(
            [...document.querySelectorAll('a')].map(a => a.textContent)
        ).toEqual(['Next'])

        mount(PageLinks, {
            page: paginated(
                [],
                { current_page: 2, last_page: 2 },
                { prev: '/?page=1' }
            )
        })
        expect(find('a').getAttribute('href')).toBe('/?page=1')
    })
})

describe('StarPoster', () => {
    test('draws the initials when there is no portrait', () => {
        mount(StarPoster, { star: star(), sizes: '48px' })
        expect(text()).toBe('NV')
        expect(document.querySelector('img')).toBeNull()
    })

    test('shows the portrait, described by the name', () => {
        mount(StarPoster, {
            star: star({ id: 2, image: '/nora.webp' }),
            showName: true,
            sizes: '48px'
        })
        expect(find('img').getAttribute('alt')).toBe('Nora Valmont')
        expect(find('p').textContent).toContain('Valmont')
    })

    test('works before the profile has an id', () => {
        mount(StarPoster, {
            star: { ...star(), id: undefined },
            sizes: '48px'
        })
        expect(find('.poster').style.getPropertyValue('--spot-x')).toBe('-22%')
    })

    test('offers smaller files for the portraits of the site only', () => {
        mount(StarPoster, {
            star: star({ image: 'http://localhost/stars/nora/portrait' }),
            sizes: '48px'
        })
        expect(find('img').getAttribute('sizes')).toBe('48px')
        expect(find('img').getAttribute('srcset')).toBe(
            [160, 480, 960]
                .map(
                    width =>
                        `http://localhost/stars/nora/portrait?width=${width} ${width}w`
                )
                .join(', ')
        )
        expect(find('img').getAttribute('loading')).toBe('lazy')
    })

    test('loads the main image of a page first', () => {
        mount(StarPoster, {
            star: star({ image: 'https://example.com/nora.webp' }),
            sizes: '100vw',
            priority: true
        })
        expect(find('img').hasAttribute('srcset')).toBe(false)
        expect(find('img').getAttribute('loading')).toBe('eager')
        expect(find('img').getAttribute('fetchpriority')).toBe('high')
    })
})

test('StatusBadge names the status', () => {
    mount(StatusBadge, { status: 'in_review' })
    expect(text()).toBe('In review')
})
