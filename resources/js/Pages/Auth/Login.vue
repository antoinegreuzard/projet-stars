<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import FormField from '@/Components/FormField.vue'
import AuthLayout from '@/Layouts/AuthLayout.vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'

defineProps<{ canResetPassword?: boolean; status?: string }>()

const page = usePage()

const form = useForm({
    email: '',
    password: '',
    remember: false
})

const loginAs = (email: string, password: string) => {
    form.email = email
    form.password = password
    submit()
}

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password')
    })
}
</script>

<template>
    <AuthLayout :title="t('Log in')" :status="status">
        <section v-if="page.props.demo" class="mb-10 rounded-lg bg-wing p-5">
            <h2 class="text-xl">{{ t('Try the demo') }}</h2>
            <p class="mt-2">
                {{
                    t(
                        'The content is reset regularly. Change anything you like.'
                    )
                }}
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <AppButton
                    v-for="(email, role) in page.props.demo.accounts"
                    :key="role"
                    variant="secondary"
                    :disabled="form.processing"
                    @click="loginAs(email, page.props.demo.password)"
                    >{{
                        role === 'editor'
                            ? t('Log in as an editor')
                            : t('Log in as a contributor')
                    }}</AppButton
                >
            </div>
        </section>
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
            <FormField
                id="password"
                v-model="form.password"
                :label="t('Password')"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <label class="flex items-center gap-2">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="rounded text-curtain focus:ring-curtain"
                />
                {{ t('Stay logged in') }}
            </label>
            <div class="flex items-center justify-between gap-4">
                <AppButton type="submit" :disabled="form.processing">{{
                    t('Log in')
                }}</AppButton>
                <Link
                    v-if="canResetPassword && !page.props.demo"
                    :href="route('password.request')"
                    class="text-link"
                    >{{ t('I forgot my password') }}</Link
                >
            </div>
            <p v-if="canResetPassword && !page.props.demo">
                {{
                    t(
                        'Just signed up? Open the link we sent you first. If you cannot find it, choose a new password: that confirms your address too.'
                    )
                }}
            </p>
        </form>
    </AuthLayout>
</template>
