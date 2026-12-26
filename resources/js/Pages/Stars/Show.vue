<script setup lang="ts">
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { categoryLabels } from '@/labels'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { Star } from '@/types'
import { Head, Link } from '@inertiajs/vue3'

defineProps<{ star: Star; related: Star[] }>()
</script>

<template>
    <AppLayout>
        <Head :title="`${star.first_name} ${star.name}`" />

        <article class="grid items-start gap-8 md:grid-cols-2 md:gap-14">
            <StarPoster :star="star" />
            <div class="md:py-6">
                <StatusBadge
                    v-if="star.status !== 'published'"
                    :status="star.status"
                    class="mb-4"
                />
                <h1 class="text-5xl leading-none wrap-break-word lg:text-7xl">
                    {{ star.first_name }}<br />{{ star.name }}
                </h1>
                <Link
                    :href="route('home', { category: star.category })"
                    class="mt-6 inline-block rounded-full px-4 py-2 font-medium"
                    :style="{
                        background: `var(--color-gel-${star.category})`
                    }"
                    >{{ categoryLabels[star.category] }}</Link
                >
                <p
                    class="mt-8 max-w-prose text-lg leading-relaxed whitespace-pre-line"
                >
                    {{ star.description ?? 'No biography yet.' }}
                </p>
            </div>
        </article>

        <section v-if="related.length" class="mt-16">
            <h2 class="text-2xl">
                More in {{ categoryLabels[star.category].toLowerCase() }}
            </h2>
            <ul class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
                <li v-for="other in related" :key="other.id">
                    <Link
                        :href="route('stars.show', other.slug)"
                        class="block rounded-sm"
                        :aria-label="`${other.first_name} ${other.name}`"
                    >
                        <StarPoster :star="other" show-name />
                    </Link>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
