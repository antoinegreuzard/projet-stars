import { type Message, t } from '@/i18n'
import type { Activity, Category, FieldChange, Status } from '@/types'

const categories: Record<Category, Message> = {
    film: 'Film',
    music: 'Music',
    sport: 'Sport',
    stage: 'Stage',
    television: 'Television',
    other: 'Other'
}

const statuses: Record<Status, Message> = {
    draft: 'Draft',
    in_review: 'In review',
    published: 'Published'
}

const fields: Record<string, Message> = {
    first_name: 'first name',
    name: 'last name',
    category: 'category',
    description: 'English biography',
    description_fr: 'French biography',
    image: 'portrait'
}

const portraits: Record<
    NonNullable<Activity['details']['portrait']>,
    Message
> = {
    added: 'portrait (added)',
    replaced: 'portrait (replaced)',
    removed: 'portrait (removed)'
}

const fieldTitles: Record<FieldChange['field'], Message> = {
    first_name: 'First name',
    name: 'Last name',
    category: 'Category',
    description: 'Biography in English',
    description_fr: 'Biography in French'
}

export const fieldTitle = (field: FieldChange['field']) => t(fieldTitles[field])

export const categoryLabel = (category: Category) => t(categories[category])

export const statusLabel = (status: Status) => t(statuses[status])

/** The name of the button that moves a profile from one status to another. */
export const transitionLabel = (from: Status, to: Status): string => {
    if (to === 'published') return t('Publish')
    if (to === 'in_review') return t('Send for review')
    return from === 'published' ? t('Unpublish') : t('Return to draft')
}

export const activityLabel = ({ type, details }: Activity): string => {
    if (type === 'created') return t('created the profile')

    if (type === 'status_changed' && details.to) {
        return t('moved it to “:status”', { status: statusLabel(details.to) })
    }

    const changed = (details.fields ?? '')
        .split(', ')
        .map(field => {
            if (field === 'image' && details.portrait) {
                return t(portraits[details.portrait])
            }
            return field in fields ? t(fields[field]) : field
        })
        .join(', ')

    return t('changed the :fields', { fields: changed })
}
