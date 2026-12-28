import { formatDate, type Message, t } from '@/i18n'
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
export const transitionLabel = (
    from: Status,
    to: Status,
    isScheduled = false
): string => {
    if (to === 'published') {
        return isScheduled ? t('Publish now') : t('Publish')
    }
    if (to === 'in_review') return t('Send for review')
    return from === 'published' ? t('Unpublish') : t('Return to draft')
}

export const activityLabel = ({ type, details }: Activity): string => {
    // In UTC, like every date of the history.
    const date = details.planned_for
        ? `${formatDate(details.planned_for, { timeStyle: 'short' })} UTC`
        : ''

    if (type === 'created') return t('created the profile')
    if (type === 'scheduled') return t('scheduled it for :date', { date })
    if (type === 'rescheduled') {
        return t('moved its publication to :date', { date })
    }
    if (type === 'schedule_cancelled') {
        return t('cancelled its publication on :date', { date })
    }

    if (type === 'status_changed' && details.to) {
        const status = statusLabel(details.to)
        if (details.plan === 'done') {
            return t('published it, as scheduled for :date', { date })
        }
        if (details.plan === 'cancelled' && details.to === 'published') {
            return t('published it without waiting for :date', { date })
        }
        return details.plan === 'cancelled'
            ? t(
                  'moved it to “:status”, which cancelled its publication on :date',
                  { status, date }
              )
            : t('moved it to “:status”', { status })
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
