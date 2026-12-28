<script setup lang="ts">
import { starCount, t } from '@/i18n'
import { categoryLabel } from '@/labels'
import PageMeta from '@/Components/PageMeta.vue'
import PageLinks from '@/Components/PageLinks.vue'
import SearchPassage from '@/Components/SearchPassage.vue'
import StarPoster from '@/Components/StarPoster.vue'
import { useListLoading } from '@/composables/useListLoading'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { CatalogueStar, Category, Paginated } from '@/types'
import { Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'

const props = defineProps<{
    stars: Paginated<CatalogueStar>
    filters: {
        search: string
        category: Category | null
        sort: 'name' | 'newest'
    }
    categories: Category[]
}>()

const loading = useListLoading()
const search = ref(props.filters.search)
const category = ref<Category | ''>(props.filters.category ?? '')
const sort = ref(props.filters.sort)

/**
 * The first poster takes two rows. Passages make the rows beside it taller, and would leave a hole under it.
 */
const hasLargePoster = computed(
    () =>
        props.stars.data.length > 4 &&
        props.stars.data.every(star => star.passages.length === 0)
)

/** One address per list, for search engines: searches and sort orders only show it differently. */
const list = computed(() => {
    const { category } = props.filters
    const { current_page: page } = props.stars.meta

    return { ...(category && { category }), ...(page > 1 && { page }) }
})

const apply = () => {
    router.get(
        route('home'),
        {
            search: search.value || undefined,
            category: category.value || undefined,
            sort: sort.value === 'name' ? undefined : sort.value
        },
        {
            only: ['stars', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true
        }
    )
}

let timer: ReturnType<typeof setTimeout> | undefined
const applySoon = () => {
    clearTimeout(timer)
    timer = setTimeout(apply, 300)
}

// A visitor who opens a profile right after typing must not be sent back to the search.
const stopListening = router.on('before', () => clearTimeout(timer))
onBeforeUnmount(() => {
    clearTimeout(timer)
    stopListening()
})

const clear = () => {
    search.value = ''
    category.value = ''
    apply()
}
</script>

<template>
    <AppLayout>
        <PageMeta
            :title="t('Stars')"
            :url="route('home', { _query: list })"
            :description="
                t(
                    'Browse a directory of stars from film, music, sport, stage and television.'
                )
            "
        />

        <form role="search" @submit.prevent="apply">
            <h1 class="text-4xl sm:text-6xl">
                {{ t('Who are you looking for?') }}
            </h1>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <input
                    v-model="search"
                    type="search"
                    maxlength="100"
                    :aria-label="t('Search by name or biography')"
                    :placeholder="t('Name or biography')"
                    class="control flex-1 py-3 text-lg"
                    @input="applySoon"
                />
                <select
                    v-model="sort"
                    :aria-label="t('Sort')"
                    class="control py-3 text-lg sm:w-48"
                    @change="apply"
                >
                    <option value="name">{{ t('By name') }}</option>
                    <option value="newest">{{ t('Newest first') }}</option>
                </select>
            </div>
            <fieldset class="mt-5 flex flex-wrap gap-2">
                <legend class="sr-only">{{ t('Category') }}</legend>
                <label
                    v-for="option in ['' as const, ...categories]"
                    :key="option"
                    class="cursor-pointer rounded-full px-4 py-2 font-medium ring-velvet ring-offset-2 has-checked:ring-2 has-focus-visible:ring-4"
                    :style="{
                        background: option
                            ? `var(--color-gel-${option})`
                            : 'var(--color-wing)'
                    }"
                >
                    <input
                        v-model="category"
                        type="radio"
                        name="category"
                        :value="option"
                        class="sr-only"
                        @change="apply"
                    />
                    {{ option ? categoryLabel(option) : t('Everyone') }}
                </label>
            </fieldset>
        </form>

        <p class="mt-10 text-velvet-soft" aria-live="polite">
            {{ starCount(stars.meta.total) }}
        </p>

        <ul
            v-if="loading && stars.data.length"
            aria-hidden="true"
            class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4"
        >
            <!-- As many posters and passages as before, so that the page keeps its height. -->
            <li
                v-for="(star, index) in stars.data"
                :key="star.id"
                :class="{
                    'col-span-2 row-span-2': index === 0 && hasLargePoster
                }"
            >
                <div class="skeleton aspect-4/5 w-full" />
                <SearchPassage :passages="star.passages" class="invisible" />
            </li>
        </ul>
        <ul
            v-else-if="stars.data.length"
            class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4"
        >
            <li
                v-for="(star, index) in stars.data"
                :key="star.id"
                :class="{
                    'col-span-2 row-span-2': index === 0 && hasLargePoster
                }"
            >
                <Link
                    :href="route('stars.show', star.slug)"
                    class="block rounded-sm"
                    :aria-label="`${star.first_name} ${star.name}`"
                >
                    <StarPoster
                        :star="star"
                        show-name
                        :priority="index === 0"
                        :sizes="
                            index === 0 && hasLargePoster
                                ? '(min-width: 1280px) 608px, (min-width: 768px) 66vw, 100vw'
                                : '(min-width: 1280px) 296px, (min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw'
                        "
                    />
                </Link>
                <SearchPassage :passages="star.passages" />
            </li>
        </ul>
        <div v-else class="mt-4 rounded-lg bg-wing p-8">
            <p class="text-lg font-medium">
                {{ t('No star matches this search.') }}
            </p>
            <button type="button" class="text-link mt-2" @click="clear">
                {{ t('Show everyone') }}
            </button>
        </div>

        <PageLinks :page="stars" class="mt-10" />
    </AppLayout>
</template>
