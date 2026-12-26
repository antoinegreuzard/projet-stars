import { categoryLabel, statusLabel } from '@/labels'
import { expect, test } from 'vitest'
import documentation from '../../../storage/api-docs/api-docs.json'
import { star } from '../support/data'

// The site receives its stars from the same resource as the API. PHP tests check that the resource follows this schema.
const { Star } = documentation.components.schemas

test('the stars of these tests have the fields of the API', () => {
    expect(Object.keys(star()).sort()).toEqual(
        Object.keys(Star.properties).sort()
    )
})

test('every category and status of the API has a name on the site', () => {
    for (const category of Star.properties.category.enum) {
        expect(categoryLabel(category as never)).toBeTruthy()
    }
    for (const status of Star.properties.status.enum) {
        expect(statusLabel(status as never)).toBeTruthy()
    }
})
