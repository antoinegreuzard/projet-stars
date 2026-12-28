<script setup lang="ts">
import { formatDate, formatLocalDateTime, t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import PageLinks from '@/Components/PageLinks.vue'
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { useListLoading } from '@/composables/useListLoading'
import { categoryLabel, statusLabel } from '@/labels'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { DashboardStar, Paginated, Status } from '@/types'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps<{
    stars: Paginated<DashboardStar>
    filters: { search: string; status: Status | null; scheduled: boolean }
    counts: { status: Status; total: number }[]
    scheduledCount: number
}>()

const loading = useListLoading()
const search = ref(props.filters.search)
const page = usePage()
const isEditor = computed(() => page.props.auth.user?.is_editor)
const needsTwoFactor = computed(
    () => page.props.auth.user?.role === 'editor' && !isEditor.value
)
const tabs = computed(() => [
    {
        key: 'all',
        query: {},
        current: !props.filters.status && !props.filters.scheduled,
        label: t('All'),
        total: props.counts.reduce((sum, { total }) => sum + total, 0)
    },
    ...props.counts.map(({ status, total }) => ({
        key: status,
        query: { status },
        current: status === props.filters.status && !props.filters.scheduled,
        label: statusLabel(status),
        total
    })),
    // These are in review too, so they are not added to the total.
    {
        key: 'scheduled',
        query: { scheduled: 1 },
        current: props.filters.scheduled,
        label: t('Scheduled'),
        total: props.scheduledCount
    }
])

const tabUrl = (query: { status?: Status; scheduled?: number }) =>
    route('dashboard', {
        _query: {
            ...query,
            ...(props.filters.search && { search: props.filters.search })
        }
    })

const publicationDate = (date: string) =>
    t('Publication on :date', { date: formatLocalDateTime(date) })

const submitSearch = () =>
    router.get(
        route('dashboard'),
        {
            search: search.value || undefined,
            status: props.filters.status ?? undefined,
            scheduled: props.filters.scheduled ? 1 : undefined
        },
        { preserveState: true, replace: true }
    )
</script>

<template>
    <AppLayout>
        <Head :title="t('Dashboard')" />

        <section v-if="needsTwoFactor" class="mb-10 rounded-lg bg-wing p-6">
            <h2 class="text-xl">
                {{ t('Turn on two-factor authentication to publish') }}
            </h2>
            <p class="mt-2 max-w-prose">
                {{
                    t(
                        'Your editor rights are on hold: until then, you can only write and send your own profiles for review.'
                    )
                }}
            </p>
            <AppButton :href="route('profile.edit')" class="mt-4">{{
                t('Go to my account')
            }}</AppButton>
        </section>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-4xl">
                    {{ isEditor ? t('All profiles') : t('Your profiles') }}
                </h1>
                <p class="mt-3 max-w-prose text-velvet-soft">
                    {{
                        isEditor
                            ? t(
                                  'Check the profiles sent for review, then publish them or return them to draft.'
                              )
                            : t(
                                  'Write a draft, then send it for review. An editor publishes it.'
                              )
                    }}
                </p>
            </div>
            <AppButton :href="route('dashboard.stars.create')">{{
                t('Add a star')
            }}</AppButton>
        </div>

        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <nav :aria-label="t('Status')" class="flex flex-wrap gap-2">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="tabUrl(tab.query)"
                    :aria-current="tab.current ? 'page' : undefined"
                    class="rounded-md px-3 py-2 font-medium hover:bg-wing aria-[current=page]:bg-velvet aria-[current=page]:text-white"
                    >{{ tab.label }}
                    <span class="tabular-nums opacity-75">{{
                        tab.total
                    }}</span></Link
                >
            </nav>
            <form
                role="search"
                class="flex gap-2"
                @submit.prevent="submitSearch"
            >
                <input
                    v-model="search"
                    type="search"
                    maxlength="100"
                    :aria-label="t('Search by name or biography')"
                    :placeholder="t('Name or biography')"
                    class="control"
                />
                <AppButton type="submit" variant="secondary">{{
                    t('Search')
                }}</AppButton>
            </form>
        </div>

        <ul
            v-if="loading && stars.data.length"
            aria-hidden="true"
            class="mt-6 divide-y divide-line border-y border-line"
        >
            <!-- The texts stay, unseen, so that each row keeps its height even when a name wraps. -->
            <li
                v-for="star in stars.data"
                :key="star.id"
                class="grid grid-cols-[3rem_1fr_auto] items-center gap-4 py-3 sm:grid-cols-[3rem_1fr_8rem_9rem_7rem] sm:px-3"
            >
                <div class="skeleton aspect-4/5 w-full" />
                <span class="text-lg font-semibold"
                    ><span class="skeleton text-transparent select-none"
                        >{{ star.first_name }} {{ star.name }}</span
                    ><span
                        v-if="star.scheduled_for"
                        class="block text-sm font-normal text-transparent select-none"
                        >{{ publicationDate(star.scheduled_for) }}</span
                    ></span
                >
                <div class="skeleton hidden h-4 w-20 sm:block" />
                <div class="skeleton hidden h-4 w-24 sm:block" />
                <span class="text-right"
                    ><span class="skeleton inline-block rounded-full"
                        ><StatusBadge
                            :status="star.status"
                            class="invisible" /></span
                ></span>
            </li>
        </ul>
        <ul
            v-else-if="stars.data.length"
            class="mt-6 divide-y divide-line border-y border-line"
        >
            <li v-for="star in stars.data" :key="star.id">
                <Link
                    :href="route('dashboard.stars.edit', star.slug)"
                    class="grid grid-cols-[3rem_1fr_auto] items-center gap-4 py-3 hover:bg-wing sm:grid-cols-[3rem_1fr_8rem_9rem_7rem] sm:px-3"
                >
                    <StarPoster :star="star" sizes="48px" />
                    <span class="text-lg font-semibold"
                        >{{ star.first_name }} {{ star.name }}
                        <span
                            v-if="star.scheduled_for"
                            class="block text-sm font-normal text-velvet-soft"
                            >{{ publicationDate(star.scheduled_for) }}</span
                        ></span
                    >
                    <span class="hidden sm:block">{{
                        categoryLabel(star.category)
                    }}</span>
                    <span class="hidden text-velvet-soft sm:block">{{
                        formatDate(star.updated_at)
                    }}</span>
                    <span class="text-right"
                        ><StatusBadge :status="star.status"
                    /></span>
                </Link>
            </li>
        </ul>
        <div v-else class="mt-6 rounded-lg bg-wing p-8">
            <p class="text-lg font-medium">{{ t('No profile here.') }}</p>
            <Link
                v-if="filters.search || filters.status || filters.scheduled"
                :href="route('dashboard')"
                class="text-link mt-2 inline-block"
                >{{ t('Show all profiles') }}</Link
            >
            <Link
                v-else
                :href="route('dashboard.stars.create')"
                class="text-link mt-2 inline-block"
                >{{ t('Add your first star') }}</Link
            >
        </div>

        <PageLinks :page="stars" class="mt-8" />
    </AppLayout>
</template>
