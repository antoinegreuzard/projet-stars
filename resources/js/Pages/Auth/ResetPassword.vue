<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps<{ email: string; token: string }>()

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: ''
})

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation')
    })
}
</script>

<template>
    <AuthLayout :title="t('Choose a new password')">
        <form class="space-y-6" @submit.prevent="submit">
            <FormField
                id="email"
                v-model="form.email"
                :label="t('Email')"
                type="email"
                autocomplete="username"
                required
                :error="form.errors.email"
            />
            <FormField
                id="password"
                v-model="form.password"
                :label="t('Password')"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />
            <FormField
                id="password_confirmation"
                v-model="form.password_confirmation"
                :label="t('Confirm password')"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            />
            <div class="flex items-center justify-between gap-4">
                <AppButton type="submit" :disabled="form.processing">{{
                    t('Save password')
                }}</AppButton>
            </div>
        </form>
    </AuthLayout>
</template>
