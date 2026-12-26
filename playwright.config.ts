import { defineConfig, devices } from '@playwright/test'
import { demoUrl, siteUrl } from './tests/browser/urls'

const site = { ...devices['Desktop Chrome'], baseURL: siteUrl }
const demo = { ...devices['Desktop Chrome'], baseURL: demoUrl }

export default defineConfig({
    testDir: 'tests/browser',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    workers: 4,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: { trace: 'retain-on-failure' },
    // One set of images for everyone: they are taken in the Docker image of Playwright.
    snapshotPathTemplate: '{testDir}/images/{arg}{ext}',
    projects: [
        // These change the content, so they have a site of their own.
        { name: 'e2e', testDir: 'tests/browser/e2e', use: site },
        { name: 'acceptance', testDir: 'tests/browser/acceptance', use: site },
        { name: 'regression', testDir: 'tests/browser/regression', use: site },
        // These only read. They run on the demo, or on the site that BASE_URL gives.
        { name: 'smoke', testDir: 'tests/browser/smoke', use: demo },
        {
            name: 'performance',
            testDir: 'tests/browser/performance',
            workers: 1,
            use: demo
        },
        {
            name: 'load',
            testDir: 'tests/browser/load',
            workers: 1,
            use: demo
        },
        { name: 'visual', testDir: 'tests/browser/visual', use: demo }
    ],
    webServer: process.env.BASE_URL
        ? []
        : [
              {
                  command: 'tests/browser/serve.sh 8101 false',
                  url: `${siteUrl}/up`
              },
              {
                  command: 'tests/browser/serve.sh 8102 true',
                  url: `${demoUrl}/up`
              }
          ]
})
