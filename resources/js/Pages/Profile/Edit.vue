<script setup lang="ts">
import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import type { User } from '@/types'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps<{ user: User }>()

const page = usePage()
const deleteDialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)

const details = useForm({ name: props.user.name, email: props.user.email })

const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: ''
})

const deletion = useForm({ password: '' })

const saveDetails = () =>
    details.patch(route('profile.update'), { preserveScroll: true })

const savePassword = () =>
    password.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => password.reset(),
        onError: () => password.reset('password', 'password_confirmation')
    })

const deleteAccount = () =>
    deletion.delete(route('profile.destroy'), {
        preserveScroll: true,
        onFinish: () => deletion.reset()
    })
</script>

<template>
    <AppLayout>
        <Head title="Account" />
        <h1 class="text-4xl">Account</h1>

        <p v-if="page.props.demo" class="mt-6 rounded-md bg-wing p-4">
            The demo accounts are shared, so their details cannot be changed.
        </p>

        <fieldset
            :disabled="page.props.demo !== null"
            class="mt-10 max-w-lg space-y-14 disabled:opacity-60"
        >
            <form class="space-y-6" @submit.prevent="saveDetails">
                <h2 class="text-2xl">Your details</h2>
                <FormField
                    id="name"
                    v-model="details.name"
                    label="Name"
                    autocomplete="name"
                    required
                    :error="details.errors.name"
                />
                <FormField
                    id="email"
                    v-model="details.email"
                    label="Email"
                    type="email"
                    autocomplete="username"
                    hint="You will have to confirm a new address."
                    required
                    :error="details.errors.email"
                />
                <AppButton type="submit" :disabled="details.processing"
                    >Save details</AppButton
                >
            </form>

            <form class="space-y-6" @submit.prevent="savePassword">
                <h2 class="text-2xl">Password</h2>
                <FormField
                    id="current_password"
                    v-model="password.current_password"
                    label="Current password"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="password.errors.current_password"
                />
                <FormField
                    id="password"
                    v-model="password.password"
                    label="New password"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="password.errors.password"
                />
                <FormField
                    id="password_confirmation"
                    v-model="password.password_confirmation"
                    label="Confirm new password"
                    type="password"
                    autocomplete="new-password"
                    required
                    :error="password.errors.password_confirmation"
                />
                <AppButton type="submit" :disabled="password.processing"
                    >Save password</AppButton
                >
            </form>

            <section>
                <h2 class="text-2xl">Delete your account</h2>
                <p class="mt-3 mb-5">
                    The profiles you wrote stay in the directory, without your
                    name.
                </p>
                <AppButton variant="danger" @click="deleteDialog?.open()"
                    >Delete account</AppButton
                >
            </section>
        </fieldset>

        <ConfirmDialog
            ref="deleteDialog"
            title="Delete your account?"
            confirm="Delete account"
            :processing="deletion.processing"
            @confirm="deleteAccount"
        >
            <FormField
                id="delete_password"
                v-model="deletion.password"
                label="Enter your password to confirm"
                type="password"
                autocomplete="current-password"
                required
                :error="deletion.errors.password"
            />
        </ConfirmDialog>
    </AppLayout>
</template>
