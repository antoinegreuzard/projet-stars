<script setup lang="ts">
import PageLinks from '@/Components/PageLinks.vue'
import StarPoster from '@/Components/StarPoster.vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { Category, CategoryOption, Paginated, Star } from '@/types'
import { Head, Link, router } from '@inertiajs/vue3'
import { onBeforeUnmount, ref } from 'vue'

const props = defineProps<{
    stars: Paginated<Star>
    filters: {
        search: string
        category: Category | null
        sort: 'name' | 'newest'
    }
    categories: CategoryOption[]
}>()

const search = ref(props.filters.search)
const category = ref<Category | ''>(props.filters.category ?? '')
const sort = ref(props.filters.sort)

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
        <Head title="Stars" />

        <form role="search" @submit.prevent="apply">
            <h1 class="text-4xl sm:text-6xl">Who are you looking for?</h1>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <input
                    v-model="search"
                    type="search"
                    maxlength="100"
                    aria-label="Search by name"
                    placeholder="First name or last name"
                    class="control flex-1 py-3 text-lg"
                    @input="applySoon"
                />
                <select
                    v-model="sort"
                    aria-label="Sort"
                    class="control py-3 text-lg sm:w-48"
                    @change="apply"
                >
                    <option value="name">By name</option>
                    <option value="newest">Newest first</option>
                </select>
            </div>
            <fieldset class="mt-5 flex flex-wrap gap-2">
                <legend class="sr-only">Category</legend>
                <label
                    v-for="option in [
                        { value: '' as const, label: 'Everyone' },
                        ...categories
                    ]"
                    :key="option.value"
                    class="cursor-pointer rounded-full px-4 py-2 font-medium ring-velvet ring-offset-2 has-checked:ring-2 has-focus-visible:ring-4"
                    :style="{
                        background: option.value
                            ? `var(--color-gel-${option.value})`
                            : 'var(--color-wing)'
                    }"
                >
                    <input
                        v-model="category"
                        type="radio"
                        name="category"
                        :value="option.value"
                        class="sr-only"
                        @change="apply"
                    />
                    {{ option.label }}
                </label>
            </fieldset>
        </form>

        <p class="mt-10 text-velvet-soft" aria-live="polite">
            {{ stars.meta.total }}
            {{ stars.meta.total === 1 ? 'star' : 'stars' }}
        </p>

        <ul
            v-if="stars.data.length"
            class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4"
        >
            <li
                v-for="(star, index) in stars.data"
                :key="star.id"
                :class="{
                    'col-span-2 row-span-2':
                        index === 0 && stars.data.length > 4
                }"
            >
                <Link
                    :href="route('stars.show', star.slug)"
                    class="block rounded-sm"
                    :aria-label="`${star.first_name} ${star.name}`"
                >
                    <StarPoster :star="star" show-name />
                </Link>
            </li>
        </ul>
        <div v-else class="mt-4 rounded-lg bg-wing p-8">
            <p class="text-lg font-medium">No star matches this search.</p>
            <button type="button" class="text-link mt-2" @click="clear">
                Show everyone
            </button>
        </div>

        <PageLinks :page="stars" class="mt-10" />
    </AppLayout>
</template>
