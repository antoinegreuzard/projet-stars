import { type Config } from 'ziggy-js'

export type Category =
    'film' | 'music' | 'sport' | 'stage' | 'television' | 'other'

export type Status = 'draft' | 'in_review' | 'published'

export type Language = 'en' | 'fr'

export interface User {
    id: number
    name: string
    email: string
    email_verified_at: string | null
    role: 'contributor' | 'editor'
}

export interface CurrentUser extends User {
    /** Whether the role can be used: it needs two-factor authentication. */
    is_editor: boolean
}

/** The token itself is only shown when it is created. */
export interface ApiToken {
    id: number
    name: string
    created_at: string
    last_used_at: string | null
    expires_at: string | null
}

export interface TwoFactor {
    enabled: boolean
    /** By the role of the person, who then cannot turn it off. */
    required: boolean
    recovery_codes_left: number
    /** While an app is being set up. */
    setup: { key: string; qr_code: string } | null
    /** Only once, right after they are created. */
    recovery_codes: string[]
}

export interface Star {
    id: number
    slug: string
    first_name: string
    name: string
    category: Category
    status: Status
    description: string | null
    description_fr: string | null
    image: string | null
    published_at: string | null
    updated_at: string
}

/** The part of a biography that explains a result. Put together, the parts give its text. */
export interface Passage {
    language: Language
    parts: { text: string; marked: boolean }[]
}

export interface CatalogueStar extends Star {
    /** One for each biography that matches the search, none if the name is enough. */
    passages: Passage[]
}

/** What the dashboard knows, and visitors do not. */
export interface DashboardStar extends Star {
    /** When it will be published, while it is in review. */
    scheduled_for: string | null
    /** Sent back with a decision, which is refused if the profile has changed since. */
    version: string
}

export interface Activity {
    id: number
    type:
        | 'created'
        | 'updated'
        | 'status_changed'
        | 'scheduled'
        | 'rescheduled'
        | 'schedule_cancelled'
    details: {
        fields?: string
        from?: Status
        to?: Status
        comment?: string
        portrait?: 'added' | 'replaced' | 'removed'
        planned_for?: string
        /** What a change of status did to the planned publication. */
        plan?: 'done' | 'cancelled'
        /** Why texts that once existed are unavailable. */
        values?: 'deleted' | 'limit'
    }
    /** Whether the texts that it changed can be read. */
    has_values: boolean
    user: string | null
    created_at: string
}

/** What an edit did to one field. An empty value is null. */
export interface FieldChange {
    field: 'first_name' | 'name' | 'category' | 'description' | 'description_fr'
    before: string | null
    after: string | null
}

export interface Paginated<T> {
    data: T[]
    links: { prev: string | null; next: string | null }
    meta: {
        current_page: number
        last_page: number
        total: number
    }
}

export interface Demo {
    password: string
    accounts: { editor: string; contributor: string }
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>
> = T & {
    auth: {
        user: CurrentUser | null
    }
    demo: Demo | null
    language: Language
    success: string | null
    /** On the first page only. */
    ziggy?: Config & { location: string }
}
