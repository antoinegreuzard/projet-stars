import type { Config } from 'ziggy-js'
import routes from './routes.json'

/** The routes of Laravel. A PHP test checks that this copy is up to date. */
export const ziggy = {
    url: 'http://localhost',
    port: null,
    defaults: {},
    routes,
    location: 'http://localhost/'
} as unknown as Config & { location: string }
