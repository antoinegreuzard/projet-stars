<script setup lang="ts">
import { computed, ref, useAttrs } from 'vue'

defineOptions({ inheritAttrs: false })

const props = defineProps<{
    id: string
    label: string
    error?: string
    hint?: string
    multiline?: boolean
}>()

const model = defineModel<string>({ required: true })
const attrs = useAttrs()
const control = ref<HTMLInputElement | HTMLTextAreaElement | null>(null)

const describedBy = computed(() => {
    if (props.error) return `${props.id}-error`
    return props.hint ? `${props.id}-hint` : undefined
})

defineExpose({ focus: () => control.value?.focus() })
</script>

<template>
    <div>
        <label :for="id" class="mb-1.5 block font-medium">{{ label }}</label>
        <component
            :is="multiline ? 'textarea' : 'input'"
            :id="id"
            ref="control"
            v-bind="attrs"
            :value="model"
            class="control"
            :class="{ 'border-alert': error }"
            :aria-invalid="error ? true : undefined"
            :aria-describedby="describedBy"
            @input="model = $event.target.value"
        />
        <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-sm text-alert">
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="`${id}-hint`"
            class="mt-1.5 text-sm text-velvet-soft"
        >
            {{ hint }}
        </p>
    </div>
</template>
