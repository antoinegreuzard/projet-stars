<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'

const page = usePage()
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <a
            href="#content"
            class="sr-only focus:not-sr-only focus:absolute focus:m-2 focus:bg-white focus:p-3"
            >Skip to content</a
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
                <nav
                    aria-label="Main"
                    class="flex flex-wrap items-center gap-x-6 gap-y-1 [&>*]:py-1 [&>*]:underline-offset-8 [&>*]:outline-white [&>*:hover]:underline"
                >
                    <Link :href="route('home')">Stars</Link>
                    <template v-if="page.props.auth.user">
                        <Link :href="route('dashboard')">Dashboard</Link>
                        <Link :href="route('profile.edit')">Account</Link>
                        <Link :href="route('logout')" method="post" as="button"
                            >Log out</Link
                        >
                    </template>
                    <template v-else>
                        <Link :href="route('login')">Log in</Link>
                        <Link v-if="!page.props.demo" :href="route('register')"
                            >Sign up</Link
                        >
                    </template>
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
                    The people in this directory are fictional and their
                    portraits AI-generated, except for Antoine Greuzard, who
                    built it.
                </p>
                <div class="flex gap-6">
                    <a :href="route('l5-swagger.default.api')" class="text-link"
                        >API documentation</a
                    >
                    <a
                        href="https://github.com/antoinegreuzard/projet-stars"
                        class="text-link"
                        >Source code</a
                    >
                </div>
            </div>
        </footer>
    </div>
</template>
