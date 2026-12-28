<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'

const form = useForm({ code: '' })

const submit = () => {
    form.post(route('two-factor.login'), {
        onFinish: () => form.reset()
    })
}
</script>

<template>
    <AuthLayout
        :title="t('Enter your code')"
        :intro="t('Your account is protected by two-factor authentication.')"
    >
        <form class="space-y-6" @submit.prevent="submit">
            <FormField
                id="code"
                v-model="form.code"
                :label="t('Code')"
                autocomplete="one-time-code"
                autocapitalize="none"
                spellcheck="false"
                :hint="t('The 6 digits shown by your app, or a recovery code.')"
                required
                autofocus
                :error="form.errors.code"
            />
            <div class="flex items-center justify-between gap-4">
                <AppButton type="submit" :disabled="form.processing">{{
                    t('Log in')
                }}</AppButton>
                <Link :href="route('login')" class="text-link">{{
                    t('Use another account')
                }}</Link>
            </div>
        </form>
    </AuthLayout>
</template>
