import vue from '@vitejs/plugin-vue'
import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vitest/config'

export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('resources/js', import.meta.url))
        }
    },
    test: {
        environment: 'happy-dom',
        environmentOptions: { happyDOM: { url: 'http://localhost/' } },
        include: ['tests/js/**/*.test.ts'],
        setupFiles: 'tests/js/support/setup.ts',
        restoreMocks: true,
        coverage: {
            provider: 'v8',
            // Listed here so that a file without any test counts as 0 %.
            include: ['resources/js/**/*.{ts,vue}'],
            exclude: ['resources/js/types/**'],
            reporter: ['text', 'html'],
            thresholds: {
                lines: 90,
                functions: 90,
                statements: 90,
                branches: 90
            }
        }
    }
})
