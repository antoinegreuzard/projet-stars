<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { useForm } from '@inertiajs/vue3'

defineProps<{ status?: string }>()

const form = useForm({ email: '' })

const submit = () => {
    form.post(route('password.email'))
}
</script>

<template>
    <AuthLayout
        :title="t('Reset your password')"
        :intro="
            t(
                'Enter your email. We will send you a link to choose a new password.'
            )
        "
        :status="status"
    >
        <form class="space-y-6" @submit.prevent="submit">
            <FormField
                id="email"
                v-model="form.email"
                :label="t('Email')"
                type="email"
                autocomplete="username"
                required
                autofocus
                :error="form.errors.email"
            />
            <div class="flex items-center justify-between gap-4">
                <AppButton type="submit" :disabled="form.processing">{{
                    t('Send the link')
                }}</AppButton>
            </div>
        </form>
    </AuthLayout>
</template>
