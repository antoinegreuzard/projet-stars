<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = withDefaults(
    defineProps<{
        href?: string
        variant?: 'primary' | 'secondary' | 'danger'
        type?: 'button' | 'submit'
        disabled?: boolean
    }>(),
    { href: undefined, variant: 'primary', type: 'button', disabled: false }
)

const variants = {
    primary: 'bg-velvet text-white hover:bg-curtain',
    secondary:
        'bg-white text-velvet ring-1 ring-velvet ring-inset hover:bg-wing',
    danger: 'bg-white text-alert ring-1 ring-alert ring-inset hover:bg-alert hover:text-white'
}

const classes = computed(() => [
    'inline-flex items-center justify-center rounded-md px-4 py-2.5 font-semibold transition-colors disabled:opacity-50',
    variants[props.variant]
])
</script>

<template>
    <Link v-if="href" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
