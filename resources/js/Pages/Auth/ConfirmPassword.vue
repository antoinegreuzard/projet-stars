<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { useForm } from '@inertiajs/vue3'

const form = useForm({ password: '' })

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset('password')
    })
}
</script>

<template>
    <AuthLayout
        :title="t('Confirm your password')"
        :intro="t('This part of the site is protected.')"
    >
        <form class="space-y-6" @submit.prevent="submit">
            <FormField
                id="password"
                v-model="form.password"
                :label="t('Password')"
                type="password"
                autocomplete="current-password"
                required
                autofocus
                :error="form.errors.password"
            />
            <div class="flex items-center justify-between gap-4">
                <AppButton type="submit" :disabled="form.processing">{{
                    t('Confirm')
                }}</AppButton>
            </div>
        </form>
    </AuthLayout>
</template>
