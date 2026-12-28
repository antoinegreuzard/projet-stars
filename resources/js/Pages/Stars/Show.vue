<script setup lang="ts">
import PageMeta from '@/Components/PageMeta.vue'
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { biography, t } from '@/i18n'
import { categoryLabel } from '@/labels'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { Star } from '@/types'
import { Link } from '@inertiajs/vue3'
import { setStructuredData, type StructuredData } from '@/structuredData'
import { computed, onBeforeUnmount, onMounted, watch } from 'vue'

const props = defineProps<{
    star: Star
    related: Star[]
    structuredData: StructuredData | null
}>()

const text = computed(() => biography(props.star))

onMounted(() => setStructuredData(props.structuredData))
watch(() => props.structuredData, setStructuredData)
// Before the next page is there: it may be another profile.
onBeforeUnmount(() => setStructuredData(null))
</script>

<template>
    <AppLayout>
        <PageMeta
            :title="`${star.first_name} ${star.name}`"
            :url="route('stars.show', star.slug)"
            :description="text?.text"
            :image="star.image"
        />

        <article class="grid items-start gap-8 md:grid-cols-2 md:gap-14">
            <StarPoster
                :star="star"
                priority
                sizes="(min-width: 1280px) 588px, (min-width: 768px) 50vw, 100vw"
            />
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
                    >{{ categoryLabel(star.category) }}</Link
                >
                <p
                    class="mt-8 max-w-prose text-lg leading-relaxed whitespace-pre-line"
                    :lang="text?.language"
                >
                    {{ text?.text ?? t('No biography yet.') }}
                </p>
            </div>
        </article>

        <section v-if="related.length" class="mt-16">
            <h2 class="text-2xl">
                {{
                    t('More in :category', {
                        category: categoryLabel(star.category).toLowerCase()
                    })
                }}
            </h2>
            <ul class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
                <li v-for="other in related" :key="other.id">
                    <Link
                        :href="route('stars.show', other.slug)"
                        class="block rounded-sm"
                        :aria-label="`${other.first_name} ${other.name}`"
                    >
                        <StarPoster
                            :star="other"
                            show-name
                            sizes="(min-width: 1280px) 296px, (min-width: 768px) 25vw, 50vw"
                        />
                    </Link>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
