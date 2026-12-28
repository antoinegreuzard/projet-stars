<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import type { TwoFactor } from '@/types'
import { router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps<{ twoFactor: TwoFactor }>()

type Action = 'start' | 'renew' | 'stop'

const dialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const action = ref<Action>('start')
const confirmation = useForm({ current_password: '', code: '' })
const setup = useForm({ code: '' })

const texts = computed(
    () =>
        ({
            start: props.twoFactor.enabled
                ? {
                      title: t('Replace the app?'),
                      confirm: t('Continue')
                  }
                : {
                      title: t('Turn on two-factor authentication?'),
                      confirm: t('Continue')
                  },
            renew: {
                title: t('Get new recovery codes?'),
                confirm: t('Get new codes')
            },
            stop: {
                title: t('Turn off two-factor authentication?'),
                confirm: t('Turn off')
            }
        })[action.value]
)

const codeHint = computed(() =>
    action.value === 'renew'
        ? t('The 6 digits shown by your app.')
        : t('The 6 digits shown by your app, or a recovery code.')
)

const ask = (next: Action) => {
    action.value = next
    confirmation.reset()
    confirmation.clearErrors()
    dialog.value?.open()
}

const confirm = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => dialog.value?.close(),
        onFinish: () => confirmation.reset()
    }

    if (action.value === 'start') {
        confirmation.post(route('profile.two-factor.store'), options)
    } else if (action.value === 'renew') {
        confirmation.post(route('profile.two-factor.recovery-codes'), options)
    } else {
        confirmation.delete(route('profile.two-factor.destroy'), options)
    }
}

const finish = () =>
    setup.put(route('profile.two-factor.update'), {
        preserveScroll: true,
        onFinish: () => setup.reset()
    })

const cancel = () =>
    router.delete(route('profile.two-factor.cancel'), { preserveScroll: true })
</script>

<template>
    <section>
        <h2 class="text-2xl">{{ t('Two-factor authentication') }}</h2>
        <p class="mt-3">
            {{
                twoFactor.enabled
                    ? t(
                          'It is on: signing in takes your password and a code from your app.'
                      )
                    : t(
                          'It is off. Turn it on so that a stolen password is not enough to get into your account.'
                      )
            }}
        </p>

        <p
            v-if="!twoFactor.setup && setup.errors.code"
            role="alert"
            class="mt-3 text-alert"
        >
            {{ setup.errors.code }}
        </p>

        <div
            v-if="twoFactor.recovery_codes.length"
            class="mt-5 rounded-md bg-wing p-4"
        >
            <h3 class="font-semibold">{{ t('Your recovery codes') }}</h3>
            <p class="mt-1">
                {{
                    t(
                        'Keep them somewhere safe: they let you in without your phone, once each. They will not be shown again.'
                    )
                }}
            </p>
            <ul class="mt-3 grid gap-x-6 gap-y-1 font-mono sm:grid-cols-2">
                <li v-for="code in twoFactor.recovery_codes" :key="code">
                    {{ code }}
                </li>
            </ul>
        </div>

        <form
            v-if="twoFactor.setup"
            class="mt-5 space-y-6"
            @submit.prevent="finish"
        >
            <div>
                <p>
                    {{
                        t(
                            'Scan this image with an authenticator app, then enter the code it shows.'
                        )
                    }}
                </p>
                <img
                    :src="twoFactor.setup.qr_code"
                    :alt="t('QR code of your key')"
                    width="200"
                    height="200"
                    class="mt-4 rounded-md ring-1 ring-line"
                />
                <p class="mt-4 text-sm text-velvet-soft">
                    {{ t('Or type this key in the app:') }}
                </p>
                <code class="wrap-anywhere">{{
                    twoFactor.setup.key.match(/.{1,4}/g)?.join(' ')
                }}</code>
            </div>
            <FormField
                id="two_factor_setup_code"
                v-model="setup.code"
                :label="t('Code shown by the app')"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                :error="setup.errors.code"
            />
            <div class="flex gap-3">
                <AppButton type="submit" :disabled="setup.processing">{{
                    t('Confirm')
                }}</AppButton>
                <AppButton variant="secondary" @click="cancel">{{
                    t('Cancel')
                }}</AppButton>
            </div>
        </form>

        <template v-else-if="twoFactor.enabled">
            <p v-if="twoFactor.required" class="mt-3">
                {{ t('Editors need it to publish: it cannot be turned off.') }}
            </p>
            <p class="mt-3">
                {{
                    t('Recovery codes left: :count.', {
                        count: twoFactor.recovery_codes_left
                    })
                }}
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <AppButton variant="secondary" @click="ask('start')">{{
                    t('Replace the app')
                }}</AppButton>
                <AppButton variant="secondary" @click="ask('renew')">{{
                    t('Get new recovery codes')
                }}</AppButton>
                <AppButton
                    v-if="!twoFactor.required"
                    variant="danger"
                    @click="ask('stop')"
                    >{{ t('Turn off') }}</AppButton
                >
            </div>
        </template>

        <AppButton v-else class="mt-5" @click="ask('start')">{{
            t('Turn on')
        }}</AppButton>

        <ConfirmDialog
            ref="dialog"
            :title="texts.title"
            :confirm="texts.confirm"
            :variant="action === 'stop' ? 'danger' : 'primary'"
            :processing="confirmation.processing"
            @confirm="confirm"
        >
            <p v-if="action === 'start' && !twoFactor.enabled">
                {{
                    t(
                        'Your other browsers will be signed out and your API tokens revoked.'
                    )
                }}
            </p>
            <FormField
                id="two_factor_password"
                v-model="confirmation.current_password"
                :label="t('Current password')"
                type="password"
                autocomplete="current-password"
                required
                :error="confirmation.errors.current_password"
            />
            <FormField
                v-if="twoFactor.enabled"
                id="two_factor_code"
                v-model="confirmation.code"
                :label="t('Code')"
                autocomplete="one-time-code"
                autocapitalize="none"
                spellcheck="false"
                :hint="codeHint"
                required
                :error="confirmation.errors.code"
            />
        </ConfirmDialog>
    </section>
</template>
