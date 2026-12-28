<script setup lang="ts">
import { formatLocalDateTime, t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import ScheduleDialog from '@/Components/ScheduleDialog.vue'
import StarHistory from '@/Components/StarHistory.vue'
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { categoryLabel, transitionLabel } from '@/labels'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { Activity, Category, DashboardStar, Status } from '@/types'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps<{
    star: DashboardStar | null
    categories: Category[]
    activities: Activity[]
    hasOlderActivities: boolean
    returned: Activity | null
    can: { update: boolean; delete: boolean; transitions: Status[] }
}>()

const page = usePage()
const deleteDialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const returnDialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const scheduleDialog = ref<InstanceType<typeof ScheduleDialog> | null>(null)
const preview = ref<string | null>(null)

const savedValues = () => ({
    first_name: props.star?.first_name ?? '',
    name: props.star?.name ?? '',
    category: (props.star?.category ?? 'film') as Category,
    description: props.star?.description ?? '',
    description_fr: props.star?.description_fr ?? '',
    image: null as File | null,
    remove_image: false
})
const form = useForm(savedValues())

// A refused decision brings back the profile as someone else changed it: the fields must show that text, not the old one.
watch(
    () => props.star?.updated_at,
    () => {
        if (form.isDirty) return
        form.defaults(savedValues())
        form.reset()
    }
)

/** When it will be published, written for this device. */
const plannedFor = computed(() =>
    props.star?.scheduled_for
        ? formatLocalDateTime(props.star.scheduled_for)
        : null
)
/** Choosing the date of a publication takes the right to publish. */
const canSchedule = computed(() => props.can.transitions.includes('published'))

const title = computed(() =>
    props.star ? `${props.star.first_name} ${props.star.name}` : t('Add a star')
)

const poster = computed(() => ({
    id: props.star?.id,
    first_name: form.first_name || '?',
    name: form.name,
    category: form.category,
    image:
        preview.value ??
        (form.remove_image ? null : (props.star?.image ?? null))
}))

const setImage = (file: File | null) => {
    if (preview.value) URL.revokeObjectURL(preview.value)
    form.image = file
    preview.value = file ? URL.createObjectURL(file) : null
}

const chooseImage = (event: Event) => {
    setImage((event.target as HTMLInputElement).files?.[0] ?? null)
    form.remove_image = false
}

const removeImage = () => {
    setImage(null)
    form.remove_image = true
}

const save = () => {
    const star = props.star

    if (!star) {
        form.post(route('dashboard.stars.store'))
        return
    }

    // PHP only reads uploaded files from a POST request, hence the _method field.
    form.transform(data => ({ ...data, _method: 'put' })).post(
        route('dashboard.stars.update', star.slug),
        {
            preserveScroll: true,
            onSuccess: () => {
                setImage(null)
                form.remove_image = false
                form.defaults()
            }
        }
    )
}

const statusForm = useForm({ status: 'draft' as Status, comment: '' })

// A comment typed in a window that was then closed must not go with another change.
statusForm.transform(({ status, comment }) => ({
    status,
    ...(status === 'draft' && { comment }),
    // The decision is about what this page shows: the server refuses it if the profile has changed since.
    seen: props.star?.updated_at
}))

/** Editors are offered to explain why a profile returns to draft. */
const isReviewer = computed(() => page.props.auth.user?.is_editor)

const changeStatus = (status: Status) => {
    if (!props.star) return

    statusForm.status = status
    statusForm.patch(route('dashboard.stars.status', props.star.slug), {
        onSuccess: () => {
            returnDialog.value?.close()
            statusForm.reset()
        },
        onError: errors => {
            if (!errors.comment) returnDialog.value?.close()
        }
    })
}

const chooseStatus = (status: Status) => {
    if (status === 'draft' && (isReviewer.value || plannedFor.value)) {
        returnDialog.value?.open()
    } else changeStatus(status)
}

const cancelling = ref(false)
const plannedTitle = ref<HTMLHeadingElement | null>(null)
const scheduleButton = ref<InstanceType<typeof AppButton> | null>(null)

/** The button that was pressed may be gone: the focus goes to what took its place. */
const focusSchedule = async () => {
    await nextTick()
    const target: HTMLElement | undefined =
        plannedTitle.value ?? scheduleButton.value?.$el
    target?.focus()
}

const cancelSchedule = () => {
    if (!props.star) return

    router.delete(route('dashboard.stars.schedule.destroy', props.star.slug), {
        preserveScroll: true,
        onStart: () => (cancelling.value = true),
        onFinish: () => {
            cancelling.value = false
            void focusSchedule()
        }
    })
}

const destroy = () => {
    if (props.star) {
        router.delete(route('dashboard.stars.destroy', props.star.slug))
    }
}

onBeforeUnmount(() => setImage(null))
</script>

<template>
    <AppLayout>
        <Head :title="title" />

        <Link :href="route('dashboard')" class="text-link">{{
            t('Dashboard')
        }}</Link>
        <div class="mt-4 flex flex-wrap items-center gap-4">
            <h1 class="text-4xl wrap-anywhere">{{ title }}</h1>
            <StatusBadge v-if="star" :status="star.status" />
        </div>

        <div v-if="star" class="mt-6 flex flex-wrap items-center gap-3">
            <AppButton
                v-for="status in can.transitions"
                :key="status"
                :variant="status === 'draft' ? 'secondary' : 'primary'"
                :disabled="form.isDirty || statusForm.processing"
                @click="chooseStatus(status)"
                >{{
                    transitionLabel(star.status, status, plannedFor !== null)
                }}</AppButton
            >
            <AppButton
                v-if="canSchedule && !plannedFor"
                ref="scheduleButton"
                variant="secondary"
                aria-haspopup="dialog"
                :disabled="form.isDirty || statusForm.processing"
                @click="scheduleDialog?.open()"
                >{{ t('Schedule') }}</AppButton
            >
            <Link :href="route('stars.show', star.slug)" class="text-link px-2">
                {{
                    star.status === 'published'
                        ? t('View page')
                        : t('Preview page')
                }}
            </Link>
            <p v-if="form.isDirty && can.transitions.length">
                {{ t('Save your changes first.') }}
            </p>
        </div>
        <p v-if="page.props.errors.status" role="alert" class="mt-3 text-alert">
            {{ page.props.errors.status }}
        </p>

        <section
            v-if="plannedFor"
            class="mt-6 max-w-3xl rounded-md bg-wing p-4"
            aria-labelledby="planned-title"
        >
            <h2
                id="planned-title"
                ref="plannedTitle"
                class="text-lg"
                tabindex="-1"
            >
                {{ t('Publication on :date', { date: plannedFor }) }}
            </h2>
            <div v-if="canSchedule" class="mt-3 flex flex-wrap gap-3">
                <AppButton
                    variant="secondary"
                    aria-haspopup="dialog"
                    :disabled="form.isDirty || cancelling"
                    @click="scheduleDialog?.open()"
                    >{{ t('Change the date') }}</AppButton
                >
                <AppButton
                    variant="secondary"
                    :disabled="form.isDirty || cancelling"
                    @click="cancelSchedule"
                    >{{ t('Cancel the publication') }}</AppButton
                >
            </div>
        </section>

        <section
            v-if="returned"
            class="mt-6 max-w-3xl rounded-md bg-wing p-4"
            aria-labelledby="returned-title"
        >
            <h2 id="returned-title" class="text-lg">
                {{
                    returned.user
                        ? t('Comment from :name', { name: returned.user })
                        : t('Comment from a deleted account')
                }}
            </h2>
            <p class="mt-2 wrap-anywhere whitespace-pre-line">
                {{ returned.details.comment }}
            </p>
        </section>

        <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_20rem] lg:gap-16">
            <form @submit.prevent="save">
                <p v-if="!can.update" class="mb-6 rounded-md bg-wing p-4">
                    {{
                        t(
                            'This profile can no longer be edited here. Return it to draft, or ask an editor if it is already published.'
                        )
                    }}
                </p>
                <fieldset
                    :disabled="!can.update || form.processing"
                    class="space-y-6 disabled:opacity-70"
                >
                    <div class="grid gap-6 sm:grid-cols-2">
                        <FormField
                            id="first_name"
                            v-model="form.first_name"
                            :label="t('First name')"
                            maxlength="255"
                            required
                            :error="form.errors.first_name"
                        />
                        <FormField
                            id="name"
                            v-model="form.name"
                            :label="t('Last name')"
                            maxlength="255"
                            required
                            :error="form.errors.name"
                        />
                    </div>
                    <div>
                        <label
                            for="category"
                            class="mb-1.5 block font-medium"
                            >{{ t('Category') }}</label
                        >
                        <select
                            id="category"
                            v-model="form.category"
                            class="control sm:w-1/2"
                        >
                            <option
                                v-for="option in categories"
                                :key="option"
                                :value="option"
                            >
                                {{ categoryLabel(option) }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.category"
                            class="mt-1.5 text-sm text-alert"
                        >
                            {{ form.errors.category }}
                        </p>
                    </div>
                    <FormField
                        id="description"
                        v-model="form.description"
                        :label="t('Biography in English')"
                        :hint="
                            t(
                                'Write in one language or both. If one is missing, visitors read the other.'
                            )
                        "
                        multiline
                        rows="6"
                        maxlength="5000"
                        :error="form.errors.description"
                    />
                    <FormField
                        id="description_fr"
                        v-model="form.description_fr"
                        :label="t('Biography in French')"
                        multiline
                        rows="6"
                        maxlength="5000"
                        :error="form.errors.description_fr"
                    />
                    <p v-if="page.props.demo" class="text-velvet-soft">
                        {{ t('Portrait uploads are turned off on the demo.') }}
                    </p>
                    <div v-else>
                        <label for="image" class="mb-1.5 block font-medium">{{
                            t('Portrait')
                        }}</label>
                        <input
                            id="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/gif,image/bmp"
                            aria-describedby="image-hint"
                            class="block w-full file:mr-4 file:rounded-md file:border-0 file:bg-wing file:px-4 file:py-2.5 file:font-semibold file:text-velvet"
                            @change="chooseImage"
                        />
                        <p
                            id="image-hint"
                            class="mt-1.5 text-sm"
                            :class="
                                form.errors.image
                                    ? 'text-alert'
                                    : 'text-velvet-soft'
                            "
                        >
                            {{
                                form.errors.image ??
                                t(
                                    'JPEG, PNG, WebP, GIF or BMP, up to 2 MB, 4,096 px per side and 12 megapixels. The place and date of the photo are removed.'
                                )
                            }}
                        </p>
                        <button
                            v-if="poster.image"
                            type="button"
                            class="text-link mt-2"
                            @click="removeImage"
                        >
                            {{ t('Remove the portrait') }}
                        </button>
                    </div>
                    <div
                        v-if="can.update"
                        class="flex justify-between gap-4 pt-2"
                    >
                        <AppButton type="submit">{{
                            star ? t('Save changes') : t('Save draft')
                        }}</AppButton>
                        <AppButton
                            v-if="can.delete"
                            variant="danger"
                            @click="deleteDialog?.open()"
                            >{{ t('Delete') }}</AppButton
                        >
                    </div>
                </fieldset>
            </form>

            <aside class="space-y-10">
                <div class="max-w-xs">
                    <StarPoster :star="poster" show-name sizes="320px" />
                </div>
                <StarHistory
                    v-if="star && activities.length"
                    :slug="star.slug"
                    :activities="activities"
                    :has-older="hasOlderActivities"
                />
            </aside>
        </div>

        <ConfirmDialog
            ref="deleteDialog"
            :title="t('Delete :name?', { name: title })"
            :confirm="t('Delete')"
            @confirm="destroy"
        >
            <p>
                {{
                    t(
                        'The profile, its portrait and its history are deleted for good.'
                    )
                }}
            </p>
        </ConfirmDialog>

        <ConfirmDialog
            v-if="star"
            ref="returnDialog"
            :title="
                star.status === 'published'
                    ? t('Unpublish?')
                    : t('Return to draft?')
            "
            :confirm="transitionLabel(star.status, 'draft')"
            variant="primary"
            :processing="statusForm.processing"
            @confirm="changeStatus('draft')"
        >
            <p v-if="plannedFor">
                {{
                    t('The publication on :date will be cancelled.', {
                        date: plannedFor
                    })
                }}
            </p>
            <FormField
                v-if="isReviewer"
                id="comment"
                v-model="statusForm.comment"
                :label="t('Comment for the author (optional)')"
                :hint="t('It stays in the history and is sent by email.')"
                multiline
                rows="5"
                maxlength="2000"
                :error="statusForm.errors.comment"
            />
        </ConfirmDialog>

        <ScheduleDialog
            v-if="star && canSchedule"
            ref="scheduleDialog"
            :star="star"
            @saved="focusSchedule"
        />
    </AppLayout>
</template>
