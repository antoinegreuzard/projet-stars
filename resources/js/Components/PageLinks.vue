<script setup lang="ts">
import type { Paginated } from '@/types'
import { Link } from '@inertiajs/vue3'

defineProps<{ page: Paginated<unknown> }>()

const linkClass = 'rounded-md px-4 py-2.5 font-semibold ring-1 ring-inset'
</script>

<template>
    <nav
        v-if="page.meta.last_page > 1"
        aria-label="Pages"
        class="flex items-center justify-between gap-4"
    >
        <Link
            v-if="page.links.prev"
            :href="page.links.prev"
            :class="[linkClass, 'ring-velvet hover:bg-wing']"
            >Previous</Link
        >
        <span v-else :class="[linkClass, 'text-velvet-soft ring-line']"
            >Previous</span
        >
        <p>Page {{ page.meta.current_page }} of {{ page.meta.last_page }}</p>
        <Link
            v-if="page.links.next"
            :href="page.links.next"
            :class="[linkClass, 'ring-velvet hover:bg-wing']"
            >Next</Link
        >
        <span v-else :class="[linkClass, 'text-velvet-soft ring-line']"
            >Next</span
        >
    </nav>
</template>
