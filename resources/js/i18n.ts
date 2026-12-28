import type { Language, Star } from '@/types'
import { ref } from 'vue'
import fr from '../../lang/fr.json'

/** English texts are the keys, so a missing translation is a type error. */
export type Message = keyof typeof fr

/**
 * Kept apart from the page data: the back button restores old page data, which may be in the previous language.
 */
export const language = ref<Language>('en')

export const setLanguage = (value: Language) => {
    language.value = value
    if (typeof document !== 'undefined') document.documentElement.lang = value
}

export const t = (
    message: Message,
    values: Record<string, string | number> = {}
): string =>
    Object.entries(values).reduce<string>(
        (text, [name, value]) => text.replace(`:${name}`, () => String(value)),
        language.value === 'fr' ? fr[message] : message
    )

/** French uses the singular for zero, English the plural. */
export const starCount = (count: number): string =>
    new Intl.PluralRules(language.value).select(count) === 'one'
        ? t(':count star', { count })
        : t(':count stars', { count })

/** Server times are shown in UTC, because visitors are not all in the same time zone. */
export const formatDate = (
    date: string,
    options: Intl.DateTimeFormatOptions = {}
): string =>
    new Intl.DateTimeFormat(language.value === 'fr' ? 'fr-FR' : 'en-GB', {
        dateStyle: 'medium',
        timeZone: 'UTC',
        ...options
    }).format(new Date(date))

/**
 * A moment still to come, in the time zone of the device, which is written with it.
 */
export const formatLocalDateTime = (date: string, timeZone?: string): string =>
    new Intl.DateTimeFormat(language.value === 'fr' ? 'fr-FR' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZoneName: 'shortOffset',
        timeZone
    })
        .format(new Date(date))
        // The rest of the site says UTC in both languages.
        .replace('GMT', 'UTC')

/** The biography in the visitor's language, or else the one that exists. */
export const biography = (
    star: Star
): { text: string; language: Language } | null => {
    const texts = { en: star.description, fr: star.description_fr }
    const other: Language = language.value === 'fr' ? 'en' : 'fr'

    for (const code of [language.value, other]) {
        const text = texts[code]
        if (text) return { text, language: code }
    }

    return null
}
