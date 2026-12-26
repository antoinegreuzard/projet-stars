<script setup lang="ts">
import { t } from '@/i18n'
import AppButton from '@/Components/AppButton.vue'
import { ref } from 'vue'

withDefaults(
    defineProps<{
        title: string
        confirm: string
        variant?: 'primary' | 'danger'
        processing?: boolean
    }>(),
    { variant: 'danger' }
)
const emit = defineEmits<{ confirm: [] }>()

// The native dialog brings the focus trap, the Escape key and the inert background.
const dialog = ref<HTMLDialogElement | null>(null)

defineExpose({
    open: () => dialog.value?.showModal(),
    close: () => dialog.value?.close()
})
</script>

<template>
    <dialog
        ref="dialog"
        class="m-auto w-full max-w-md rounded-lg p-6 text-velvet backdrop:bg-velvet/60"
        :aria-label="title"
    >
        <form @submit.prevent="emit('confirm')">
            <h2 class="text-xl">{{ title }}</h2>
            <div class="mt-3 space-y-4"><slot /></div>
            <div class="mt-6 flex justify-end gap-3">
                <AppButton variant="secondary" @click="dialog?.close()">{{
                    t('Cancel')
                }}</AppButton>
                <AppButton
                    type="submit"
                    :variant="variant"
                    :disabled="processing"
                >
                    {{ confirm }}
                </AppButton>
            </div>
        </form>
    </dialog>
</template>
