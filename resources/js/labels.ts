import type { Activity, Category, Status } from '@/types'

export const categoryLabels: Record<Category, string> = {
    film: 'Film',
    music: 'Music',
    sport: 'Sport',
    stage: 'Stage',
    television: 'Television',
    other: 'Other'
}

export const statusLabels: Record<Status, string> = {
    draft: 'Draft',
    in_review: 'In review',
    published: 'Published'
}

/** The name of the button that moves a profile from one status to another. */
export const transitionLabel = (from: Status, to: Status): string => {
    if (to === 'published') return 'Publish'
    if (to === 'in_review') return 'Send for review'
    return from === 'published' ? 'Unpublish' : 'Return to draft'
}

const fieldLabels: Record<string, string> = {
    first_name: 'first name',
    name: 'last name',
    category: 'category',
    description: 'description',
    image: 'portrait'
}

export const activityLabel = ({ type, details }: Activity): string => {
    if (type === 'created') return 'created the profile'

    if (type === 'status_changed' && details.to) {
        return `moved it to “${statusLabels[details.to]}”`
    }

    const fields = (details.fields ?? '')
        .split(', ')
        .map(field => fieldLabels[field] ?? field)
        .join(', ')

    return `changed the ${fields}`
}
