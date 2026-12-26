<script setup lang="ts">
import { statusLabels } from '@/labels'
import type { Status } from '@/types'

defineProps<{ status: Status }>()

const styles: Record<Status, string> = {
    draft: 'bg-wing',
    in_review: 'bg-gel-film',
    published: 'bg-gel-sport'
}
</script>

<template>
    <span
        class="inline-block rounded-full px-3 py-1 text-sm font-medium whitespace-nowrap text-velvet"
        :class="styles[status]"
        >{{ statusLabels[status] }}</span
    >
</template>
