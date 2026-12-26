import { setLanguage } from '@/i18n'
import { afterEach, beforeEach } from 'vitest'
import { route } from 'ziggy-js'
import { closePage } from './page'
import { ziggy } from './ziggy'

// What the @routes directive adds to the page.
Object.assign(globalThis, { Ziggy: ziggy, route })

// The progress bar of Inertia needs it, and happy-dom does not have it.
if (typeof HTMLElement !== 'undefined') {
    HTMLElement.prototype.showPopover ??= () => undefined
    HTMLElement.prototype.hidePopover ??= () => undefined
}

beforeEach(() => {
    setLanguage('en')
    // The test of the server rendering has no window.
    if (typeof window !== 'undefined') {
        window.history.replaceState({}, '', '/')
    }
})
afterEach(closePage)
