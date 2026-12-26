<script setup lang="ts">
import { language, t } from '@/i18n'
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

const page = usePage()

/** Each language is written in itself, for those who cannot read the current one. */
const other = computed(() =>
    language.value === 'fr'
        ? { code: 'en', name: 'English' }
        : { code: 'fr', name: 'Français' }
)
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <a
            href="#content"
            class="sr-only focus:not-sr-only focus:absolute focus:m-2 focus:bg-white focus:p-3"
            >{{ t('Skip to content') }}</a
        >
        <header class="bg-velvet text-white">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-8 gap-y-2 px-4 py-4 sm:px-6"
            >
                <Link
                    :href="route('home')"
                    class="font-display text-xl font-black tracking-tight outline-white [font-stretch:140%]"
                    >Projet Stars</Link
                >
                <!-- Always on its own line on a phone: it would move there, with the whole page, once the font of the name is loaded. -->
                <nav
                    :aria-label="t('Main')"
                    class="flex basis-full flex-wrap items-center gap-x-6 gap-y-1 sm:basis-auto [&>*]:py-1 [&>*]:underline-offset-8 [&>*]:outline-white [&>*:hover]:underline"
                >
                    <Link :href="route('home')">{{ t('Stars') }}</Link>
                    <template v-if="page.props.auth.user">
                        <Link :href="route('dashboard')">{{
                            t('Dashboard')
                        }}</Link>
                        <Link :href="route('profile.edit')">{{
                            t('Account')
                        }}</Link>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            >{{ t('Log out') }}</Link
                        >
                    </template>
                    <template v-else>
                        <Link :href="route('login')">{{ t('Log in') }}</Link>
                        <Link
                            v-if="!page.props.demo"
                            :href="route('register')"
                            >{{ t('Sign up') }}</Link
                        >
                    </template>
                    <Link
                        :href="route('language')"
                        method="put"
                        :data="{ language: other.code }"
                        as="button"
                        preserve-scroll
                        preserve-state
                        :lang="other.code"
                        >{{ other.name }}</Link
                    >
                </nav>
            </div>
        </header>

        <p
            v-if="page.props.success"
            :key="page.props.success"
            role="status"
            class="bg-gel-sport px-4 py-3 text-center font-medium"
        >
            {{ page.props.success }}
        </p>

        <main
            id="content"
            class="mx-auto w-full max-w-7xl flex-1 px-4 py-10 sm:px-6 sm:py-14"
        >
            <slot />
        </main>

        <footer class="border-t border-line">
            <div
                class="mx-auto flex max-w-7xl flex-wrap justify-between gap-4 px-4 py-6 text-sm text-velvet-soft sm:px-6"
            >
                <p>
                    {{
                        t(
                            'The people in this directory are fictional and their portraits AI-generated, except for Antoine Greuzard, who built it.'
                        )
                    }}
                </p>
                <div class="flex gap-6">
                    <a
                        :href="route('l5-swagger.default.api')"
                        class="text-link"
                        >{{ t('API documentation') }}</a
                    >
                    <a
                        href="https://github.com/antoinegreuzard/projet-stars"
                        class="text-link"
                        >{{ t('Source code') }}</a
                    >
                </div>
            </div>
        </footer>
    </div>
</template>
