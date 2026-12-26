<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: ''
})

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation')
    })
}
</script>

<template>
    <AuthLayout
        :title="t('Sign up')"
        :intro="t('Contributors write profiles. Editors publish them.')"
    >
        <form class="space-y-6" @submit.prevent="submit">
            <FormField
                id="name"
                v-model="form.name"
                :label="t('Name')"
                type="text"
                autocomplete="name"
                required
                autofocus
                :error="form.errors.name"
            />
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
                    t('Create account')
                }}</AppButton>
                <Link :href="route('login')" class="text-link">{{
                    t('I have an account')
                }}</Link>
            </div>
        </form>
    </AuthLayout>
</template>
