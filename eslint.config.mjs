import js from '@eslint/js'
import typescript from '@typescript-eslint/eslint-plugin'
import { defineConfig } from 'eslint/config'
import prettier from 'eslint-plugin-prettier/recommended'
import vue from 'eslint-plugin-vue'
import globals from 'globals'

export default defineConfig([
    js.configs.recommended,
    ...typescript.configs['flat/recommended'],
    ...vue.configs['flat/recommended'],
    prettier,
    {
        files: ['resources/**/*.{ts,vue}'],
        languageOptions: {
            globals: { ...globals.browser, route: 'readonly' },
            parserOptions: { parser: '@typescript-eslint/parser' }
        },
        rules: {
            // vue-tsc already reports unknown names, types included.
            'no-undef': 'off',
            'vue/multi-word-component-names': 'off'
        }
    }
])
