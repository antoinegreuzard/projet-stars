<script setup lang="ts">
import { formatDate, t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import type { ApiToken } from '@/types'
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

defineProps<{ tokens: ApiToken[] }>()

const dialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const selected = ref<ApiToken | null>(null)
const revocation = useForm({})

const ask = (token: ApiToken) => {
    selected.value = token
    dialog.value?.open()
}

const revoke = () => {
    if (!selected.value) return

    revocation.delete(route('profile.tokens.destroy', selected.value.id), {
        preserveScroll: true,
        onFinish: () => dialog.value?.close()
    })
}
</script>

<template>
    <section>
        <h2 class="text-2xl">{{ t('API tokens') }}</h2>
        <p class="mt-3">
            {{
                t(
                    'Each token lets a device or a program act in your name. Revoke those you no longer use.'
                )
            }}
        </p>

        <ul v-if="tokens.length" class="mt-5 divide-y divide-line">
            <li
                v-for="token in tokens"
                :key="token.id"
                class="flex items-center justify-between gap-4 py-4"
            >
                <div class="min-w-0">
                    <strong class="wrap-anywhere">{{ token.name }}</strong>
                    <p class="text-sm text-velvet-soft">
                        {{
                            t('Created on :date', {
                                date: formatDate(token.created_at)
                            })
                        }}<br />
                        {{
                            token.last_used_at
                                ? t('Last used on :date', {
                                      date: formatDate(token.last_used_at)
                                  })
                                : t('Never used')
                        }}<br />
                        {{
                            token.expires_at
                                ? t('Expires on :date', {
                                      date: formatDate(token.expires_at)
                                  })
                                : t('Never expires')
                        }}
                    </p>
                </div>
                <AppButton
                    variant="danger"
                    :aria-label="t('Revoke :name', { name: token.name })"
                    @click="ask(token)"
                    >{{ t('Revoke') }}</AppButton
                >
            </li>
        </ul>
        <p v-else class="mt-5 rounded-md bg-wing p-4">
            {{ t('You have no API token.') }}
            <a href="/api/documentation" class="text-link">{{
                t('See how to get one')
            }}</a>
        </p>

        <ConfirmDialog
            ref="dialog"
            :title="t('Revoke this token?')"
            :confirm="t('Revoke')"
            :processing="revocation.processing"
            @confirm="revoke"
        >
            <p class="wrap-anywhere">
                {{
                    t('“:name” will stop working at once, for good.', {
                        name: selected?.name ?? ''
                    })
                }}
            </p>
        </ConfirmDialog>
    </section>
</template>
