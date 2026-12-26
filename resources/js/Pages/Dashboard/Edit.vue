<script setup lang="ts">
import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import StarPoster from '@/Components/StarPoster.vue'
import StatusBadge from '@/Components/StatusBadge.vue'
import { activityLabel, transitionLabel } from '@/labels'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { Activity, Category, CategoryOption, Star, Status } from '@/types'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'

const props = defineProps<{
    star: Star | null
    categories: CategoryOption[]
    activities: Activity[]
    can: { update: boolean; delete: boolean; transitions: Status[] }
}>()

const page = usePage()
const deleteDialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const preview = ref<string | null>(null)

const form = useForm({
    first_name: props.star?.first_name ?? '',
    name: props.star?.name ?? '',
    category: (props.star?.category ?? 'film') as Category,
    description: props.star?.description ?? '',
    image: null as File | null,
    remove_image: false
})

const title = computed(() =>
    props.star ? `${props.star.first_name} ${props.star.name}` : 'Add a star'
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

const changeStatus = (status: Status) => {
    if (props.star) {
        router.patch(route('dashboard.stars.status', props.star.slug), {
            status
        })
    }
}

const destroy = () => {
    if (props.star) {
        router.delete(route('dashboard.stars.destroy', props.star.slug))
    }
}

const date = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'UTC'
})

onBeforeUnmount(() => setImage(null))
</script>

<template>
    <AppLayout>
        <Head :title="title" />

        <Link :href="route('dashboard')" class="text-link">Dashboard</Link>
        <div class="mt-4 flex flex-wrap items-center gap-4">
            <h1 class="text-4xl wrap-anywhere">{{ title }}</h1>
            <StatusBadge v-if="star" :status="star.status" />
        </div>

        <div v-if="star" class="mt-6 flex flex-wrap items-center gap-3">
            <AppButton
                v-for="status in can.transitions"
                :key="status"
                :variant="status === 'draft' ? 'secondary' : 'primary'"
                :disabled="form.isDirty"
                @click="changeStatus(status)"
                >{{ transitionLabel(star.status, status) }}</AppButton
            >
            <Link :href="route('stars.show', star.slug)" class="text-link px-2">
                {{ star.status === 'published' ? 'View page' : 'Preview page' }}
            </Link>
            <p v-if="form.isDirty && can.transitions.length">
                Save your changes first.
            </p>
        </div>
        <p v-if="page.props.errors.status" role="alert" class="mt-3 text-alert">
            {{ page.props.errors.status }}
        </p>

        <div class="mt-10 grid gap-10 lg:grid-cols-[1fr_20rem] lg:gap-16">
            <form @submit.prevent="save">
                <p v-if="!can.update" class="mb-6 rounded-md bg-wing p-4">
                    This profile can no longer be edited here. Return it to
                    draft, or ask an editor if it is already published.
                </p>
                <fieldset
                    :disabled="!can.update || form.processing"
                    class="space-y-6 disabled:opacity-70"
                >
                    <div class="grid gap-6 sm:grid-cols-2">
                        <FormField
                            id="first_name"
                            v-model="form.first_name"
                            label="First name"
                            maxlength="255"
                            required
                            :error="form.errors.first_name"
                        />
                        <FormField
                            id="name"
                            v-model="form.name"
                            label="Last name"
                            maxlength="255"
                            required
                            :error="form.errors.name"
                        />
                    </div>
                    <div>
                        <label for="category" class="mb-1.5 block font-medium"
                            >Category</label
                        >
                        <select
                            id="category"
                            v-model="form.category"
                            class="control sm:w-1/2"
                        >
                            <option
                                v-for="option in categories"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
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
                        label="Biography"
                        multiline
                        rows="7"
                        maxlength="5000"
                        :error="form.errors.description"
                    />
                    <p v-if="page.props.demo" class="text-velvet-soft">
                        Portrait uploads are turned off on the demo.
                    </p>
                    <div v-else>
                        <label for="image" class="mb-1.5 block font-medium"
                            >Portrait</label
                        >
                        <input
                            id="image"
                            type="file"
                            accept="image/*"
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
                                'An image up to 2 MB, 4,096 px per side and 12 megapixels.'
                            }}
                        </p>
                        <button
                            v-if="poster.image"
                            type="button"
                            class="text-link mt-2"
                            @click="removeImage"
                        >
                            Remove the portrait
                        </button>
                    </div>
                    <div
                        v-if="can.update"
                        class="flex justify-between gap-4 pt-2"
                    >
                        <AppButton type="submit">{{
                            star ? 'Save changes' : 'Save draft'
                        }}</AppButton>
                        <AppButton
                            v-if="can.delete"
                            variant="danger"
                            @click="deleteDialog?.open()"
                            >Delete</AppButton
                        >
                    </div>
                </fieldset>
            </form>

            <aside class="space-y-10">
                <div class="max-w-xs">
                    <StarPoster :star="poster" show-name />
                </div>
                <section v-if="activities.length">
                    <h2 class="text-xl">History</h2>
                    <ol class="mt-4 space-y-4">
                        <li v-for="activity in activities" :key="activity.id">
                            <strong>{{
                                activity.user ?? 'A deleted account'
                            }}</strong>
                            {{ activityLabel(activity) }}
                            <time
                                :datetime="activity.created_at"
                                class="block text-sm text-velvet-soft"
                                >{{
                                    date.format(new Date(activity.created_at))
                                }}
                                UTC</time
                            >
                        </li>
                    </ol>
                </section>
            </aside>
        </div>

        <ConfirmDialog
            ref="deleteDialog"
            :title="`Delete ${title}?`"
            confirm="Delete"
            @confirm="destroy"
        >
            <p>
                The profile, its portrait and its history are deleted for good.
            </p>
        </ConfirmDialog>
    </AppLayout>
</template>
