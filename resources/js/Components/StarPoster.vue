<script setup lang="ts">
import { portraitSources } from '@/portraits'
import type { Category } from '@/types'
import { computed } from 'vue'

const props = defineProps<{
    star: {
        id?: number
        first_name: string
        name: string
        category: Category
        image: string | null
    }
    /** Off when the name is already written next to the poster. */
    showName?: boolean
    /** The width of the poster on the page, for the browser to choose a file. */
    sizes: string
    /** For the main image of a page: it loads first, instead of when it comes near the screen. */
    priority?: boolean
}>()

const initials = computed(
    () => `${props.star.first_name.charAt(0)}${props.star.name.charAt(0)}`
)

// Each profile keeps its own lighting: the place of the spotlight depends on its id.
const lighting = computed(() => {
    const seed = props.star.id ?? 0

    return {
        '--gel': `var(--color-gel-${props.star.category})`,
        '--spot-x': `${((seed * 37) % 50) - 22}%`,
        '--spot-y': `${((seed * 23) % 26) - 10}%`,
        '--spot-move': seed % 2 ? '6%' : '-6%'
    }
})
</script>

<template>
    <div class="poster aspect-4/5 w-full rounded-sm" :style="lighting">
        <div class="poster-spotlight" />
        <img
            v-if="star.image"
            :alt="`${star.first_name} ${star.name}`"
            class="absolute inset-0 size-full object-cover"
            :loading="priority ? 'eager' : 'lazy'"
            :fetchpriority="priority ? 'high' : undefined"
            :sizes="sizes"
            :srcset="portraitSources(star.image)"
            :src="star.image"
        />
        <span
            v-else
            aria-hidden="true"
            class="poster-initials absolute inset-0 grid place-items-center pb-[12%] font-display font-black tracking-tighter text-velvet"
            >{{ initials }}</span
        >
        <p
            v-if="showName"
            class="poster-name absolute inset-x-0 bottom-0 p-[6%] font-display font-extrabold tracking-tight wrap-break-word [font-stretch:125%]"
            :style="star.image ? 'background: var(--gel)' : ''"
        >
            {{ star.first_name }}<br />{{ star.name }}
        </p>
    </div>
</template>
