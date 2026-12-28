import type {
    Activity,
    CatalogueStar,
    CurrentUser,
    DashboardStar,
    Paginated,
    Star,
    TwoFactor
} from '@/types'

export const star = (values: Partial<Star> = {}): Star => ({
    id: 1,
    slug: 'nora-valmont',
    first_name: 'Nora',
    name: 'Valmont',
    category: 'film',
    status: 'published',
    description: 'Plays detectives.',
    description_fr: 'Interprète des détectives.',
    image: null,
    published_at: '2026-03-01T10:00:00.000000Z',
    updated_at: '2026-03-02T10:00:00.000000Z',
    ...values
})

export const catalogueStar = (
    values: Partial<CatalogueStar> = {}
): CatalogueStar => ({ ...star(), passages: [], ...values })

export const dashboardStar = (
    values: Partial<DashboardStar> = {}
): DashboardStar => ({
    ...star(),
    scheduled_for: null,
    version: 'version-1',
    ...values
})

export const user = (values: Partial<CurrentUser> = {}): CurrentUser => ({
    id: 7,
    name: 'Sacha',
    email: 'sacha@example.com',
    email_verified_at: '2026-01-01T00:00:00.000000Z',
    role: 'contributor',
    is_editor: false,
    ...values
})

export const twoFactor = (values: Partial<TwoFactor> = {}): TwoFactor => ({
    enabled: false,
    required: false,
    recovery_codes_left: 0,
    setup: null,
    recovery_codes: [],
    ...values
})

export const activity = (values: Partial<Activity> = {}): Activity => ({
    id: 1,
    type: 'created',
    details: {},
    has_values: false,
    user: 'Sacha',
    created_at: '2026-03-02T10:05:00.000000Z',
    ...values
})

export const paginated = <T>(
    data: T[],
    meta: Partial<Paginated<T>['meta']> = {},
    links: Partial<Paginated<T>['links']> = {}
): Paginated<T> => ({
    data,
    links: { prev: null, next: null, ...links },
    meta: { current_page: 1, last_page: 1, total: data.length, ...meta }
})

export const demo = {
    password: 'demo-password',
    accounts: {
        editor: 'editor@example.com',
        contributor: 'contributor@example.com'
    }
}
