<script setup lang="ts">
import AppButton from '@/Components/AppButton.vue'
import ChangeDialog from '@/Components/ChangeDialog.vue'
import { formatDate, t } from '@/i18n'
import { activityLabel } from '@/labels'
import type { Activity } from '@/types'
import { useHttp } from '@inertiajs/vue3'
import { computed, nextTick, ref, watch } from 'vue'

const props = defineProps<{
    slug: string
    activities: Activity[]
    hasOlder: boolean
}>()

type Entries = { data: Activity[]; has_older: boolean }

const http = useHttp<Record<string, never>, Entries>({})
const dialog = ref<InstanceType<typeof ChangeDialog> | null>(null)
const list = ref<HTMLOListElement | null>(null)
const older = ref<Entries | null>(null)
const failed = ref(false)

const entries = computed(() => [
    ...props.activities,
    ...(older.value?.data ?? [])
])
const hasMore = computed(() => older.value?.has_older ?? props.hasOlder)

// With a new entry at the top, the older ones would no longer follow the last of the page.
watch(
    () => props.activities.map(({ id }) => id).join(),
    () => {
        http.cancel()
        older.value = null
        failed.value = false
    }
)

const showOlder = async () => {
    if (http.processing) return
    const shown = entries.value
    const last = shown[shown.length - 1].id
    // The page may receive other entries in the meantime.
    const isCurrent = () => entries.value.at(-1)?.id === last
    failed.value = false

    try {
        const next = await http.get(
            route('dashboard.stars.history.index', {
                star: props.slug,
                before: last
            })
        )
        if (!isCurrent()) return
        older.value = {
            data: [...(older.value?.data ?? []), ...next.data],
            has_older: next.has_older
        }
        await nextTick()
        list.value
            ?.querySelectorAll<HTMLElement>(':scope > li')
            [shown.length]?.focus()
    } catch {
        failed.value = isCurrent()
    }
}

/** Edits made before the values were kept have neither. */
const missingValues = ({ type, details, has_values }: Activity) => {
    if (type !== 'updated' || has_values) return null
    if (details.values === 'deleted') {
        return t(
            'The previous values were deleted: only those of the last 50 edits are kept.'
        )
    }
    if (details.values === 'limit') {
        return t(
            'The previous values were not kept because history storage is full.'
        )
    }
    return details.portrait
        ? null
        : t('The previous values were not kept at the time.')
}
</script>

<template>
    <section aria-labelledby="history-title">
        <h2 id="history-title" class="text-xl">{{ t('History') }}</h2>
        <ol ref="list" class="mt-4 space-y-4">
            <li v-for="activity in entries" :key="activity.id" tabindex="-1">
                <div :id="`activity-${activity.id}`" class="wrap-anywhere">
                    <strong>{{
                        activity.user ?? t('A deleted account')
                    }}</strong>
                    {{ activityLabel(activity) }}
                    <time
                        :datetime="activity.created_at"
                        class="block text-sm text-velvet-soft"
                        >{{
                            formatDate(activity.created_at, {
                                timeStyle: 'short'
                            })
                        }}
                        UTC</time
                    >
                </div>
                <p
                    v-if="activity.details.comment"
                    class="mt-1 border-l-2 border-line pl-3 wrap-anywhere whitespace-pre-line"
                >
                    {{ activity.details.comment }}
                </p>
                <button
                    v-if="activity.has_values"
                    type="button"
                    class="text-link"
                    aria-haspopup="dialog"
                    :aria-describedby="`activity-${activity.id}`"
                    @click="dialog?.open(activity)"
                >
                    {{ t('See what changed') }}
                </button>
                <p
                    v-else-if="missingValues(activity)"
                    class="text-sm text-velvet-soft"
                >
                    {{ missingValues(activity) }}
                </p>
            </li>
        </ol>
        <p v-if="failed" role="alert" class="mt-4 text-alert">
            {{ t('This could not be loaded.') }}
        </p>
        <AppButton
            v-if="hasMore"
            variant="secondary"
            class="mt-4"
            @click="showOlder"
            >{{ failed ? t('Try again') : t('Show older changes') }}</AppButton
        >

        <ChangeDialog ref="dialog" :slug="slug" />
    </section>
</template>
