<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'

defineProps<{ status?: string }>()

const form = useForm({})
</script>

<template>
    <AuthLayout
        :title="t('Check your inbox')"
        :intro="
            t(
                'Open the link we sent you to confirm your email address. Then you can write your first profile.'
            )
        "
        :status="
            status === 'verification-link-sent'
                ? t('We sent you a new link.')
                : undefined
        "
    >
        <form
            class="flex items-center justify-between gap-4"
            @submit.prevent="form.post(route('verification.send'))"
        >
            <AppButton type="submit" :disabled="form.processing">{{
                t('Send a new link')
            }}</AppButton>
            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="text-link"
                >{{ t('Log out') }}</Link
            >
        </form>
    </AuthLayout>
</template>
