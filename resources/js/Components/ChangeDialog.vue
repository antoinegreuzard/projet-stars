<script setup lang="ts">
import AppButton from '@/Components/AppButton.vue'
import { formatDate, t } from '@/i18n'
import { categoryLabel, fieldTitle } from '@/labels'
import type { Activity, Category, FieldChange } from '@/types'
import { compareWords, differOnlyBySpacing, type Part } from '@/wordDiff'
import { useHttp } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps<{ slug: string }>()

const http = useHttp<Record<string, never>, { data: FieldChange[] }>({})
const dialog = ref<HTMLDialogElement | null>(null)
const title = ref<HTMLHeadingElement | null>(null)
const activity = ref<Activity | null>(null)
const changes = ref<ReturnType<typeof present>[] | null>(null)
const failed = ref(false)

/** The two versions of a field, ready to be shown. No part means an empty value. */
const present = ({ field, before, after }: FieldChange) => {
    const isBiography = field === 'description' || field === 'description_fr'
    const whole = (value: string | null): Part[] => {
        if (value === null) return []
        const text =
            field === 'category' ? categoryLabel(value as Category) : value
        return [{ text, changed: false }]
    }

    return {
        field,
        language: isBiography
            ? field === 'description'
                ? 'en'
                : 'fr'
            : undefined,
        onlySpacing: differOnlyBySpacing(before, after),
        versions:
            isBiography && before !== null && after !== null
                ? compareWords(before, after)
                : { before: whole(before), after: whole(after) }
    }
}

const load = async () => {
    const requested = activity.value
    if (!requested) return
    changes.value = null
    failed.value = false

    try {
        const { data } = await http.get(
            route('dashboard.stars.history.show', {
                star: props.slug,
                activity: requested.id
            })
        )
        if (requested === activity.value) changes.value = data.map(present)
    } catch {
        // Closing the window cancels the request.
        if (requested === activity.value) failed.value = true
    }
}

/** The button leaves with the error, so the focus goes back to the title. */
const retry = () => {
    title.value?.focus()
    void load()
}

const forget = () => {
    activity.value = null
    http.cancel()
}

defineExpose({
    open: (opened: Activity) => {
        activity.value = opened
        dialog.value?.showModal()
        void load()
    }
})
</script>

<template>
    <dialog
        ref="dialog"
        class="m-auto w-[calc(100%-2rem)] max-w-5xl rounded-lg px-4 pt-4 pb-0 text-velvet backdrop:bg-velvet/60 sm:px-6 sm:pt-6"
        aria-labelledby="change-title"
        @close="forget"
    >
        <template v-if="activity">
            <h2 id="change-title" ref="title" class="text-xl" tabindex="-1">
                {{
                    t('What changed on :date', {
                        date: `${formatDate(activity.created_at, { timeStyle: 'short' })} UTC`
                    })
                }}
            </h2>
            <div role="status">
                <p v-if="failed" class="mt-4 text-alert">
                    {{ t('This could not be loaded.') }}
                </p>
                <p v-else-if="!changes" class="mt-4">{{ t('Loading…') }}</p>
                <p v-else class="sr-only">
                    {{ t('The values are shown below.') }}
                </p>
            </div>
            <div class="mt-4 space-y-8">
                <section v-for="change in changes ?? []" :key="change.field">
                    <h3 class="text-lg">{{ fieldTitle(change.field) }}</h3>
                    <p v-if="change.onlySpacing" class="mt-1">
                        {{ t('Only the spacing differs.') }}
                    </p>
                    <div class="mt-2 grid gap-4 md:grid-cols-2">
                        <div
                            v-for="(parts, version) in change.versions"
                            :key="version"
                            class="min-w-0 rounded-md bg-wing p-4"
                        >
                            <h4 class="text-sm font-semibold">
                                {{
                                    version === 'before'
                                        ? t('Before')
                                        : t('After')
                                }}
                            </h4>
                            <p
                                v-if="parts.length"
                                class="mt-1 wrap-anywhere whitespace-pre-wrap"
                                :lang="change.language"
                                :data-version="version"
                            >
                                <template
                                    v-for="(part, index) in parts"
                                    :key="index"
                                    ><component
                                        :is="
                                            version === 'before' ? 'del' : 'ins'
                                        "
                                        v-if="part.changed"
                                        :class="
                                            version === 'before'
                                                ? 'word-removed'
                                                : 'word-added'
                                        "
                                        :data-label="
                                            version === 'before'
                                                ? t('removed:')
                                                : t('added:')
                                        "
                                        >{{ part.text }}</component
                                    ><template v-else>{{
                                        part.text
                                    }}</template></template
                                >
                            </p>
                            <p v-else class="mt-1 text-velvet-soft italic">
                                {{ t('Empty') }}
                            </p>
                        </div>
                    </div>
                </section>
            </div>
            <!-- Always in sight: a long text takes several screens on a phone. -->
            <div
                class="sticky bottom-0 mt-6 flex justify-end gap-3 border-t border-line bg-white py-4"
            >
                <AppButton v-if="failed" @click="retry">{{
                    t('Try again')
                }}</AppButton>
                <AppButton variant="secondary" @click="dialog?.close()">{{
                    t('Close')
                }}</AppButton>
            </div>
        </template>
    </dialog>
</template>
