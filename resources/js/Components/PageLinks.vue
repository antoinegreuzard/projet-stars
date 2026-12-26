<script setup lang="ts">
import { t } from '@/i18n'
import type { Paginated } from '@/types'
import { Link } from '@inertiajs/vue3'

defineProps<{ page: Paginated<unknown> }>()

const linkClass = 'rounded-md px-4 py-2.5 font-semibold ring-1 ring-inset'
</script>

<template>
    <nav
        v-if="page.meta.last_page > 1"
        :aria-label="t('Pages')"
        class="flex items-center justify-between gap-4"
    >
        <Link
            v-if="page.links.prev"
            :href="page.links.prev"
            :class="[linkClass, 'ring-velvet hover:bg-wing']"
            >{{ t('Previous') }}</Link
        >
        <span v-else :class="[linkClass, 'text-velvet-soft ring-line']">{{
            t('Previous')
        }}</span>
        <p>
            {{
                t('Page :page of :last', {
                    page: page.meta.current_page,
                    last: page.meta.last_page
                })
            }}
        </p>
        <Link
            v-if="page.links.next"
            :href="page.links.next"
            :class="[linkClass, 'ring-velvet hover:bg-wing']"
            >{{ t('Next') }}</Link
        >
        <span v-else :class="[linkClass, 'text-velvet-soft ring-line']">{{
            t('Next')
        }}</span>
    </nav>
</template>
