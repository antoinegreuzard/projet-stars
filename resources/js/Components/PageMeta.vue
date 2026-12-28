<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps<{
    title: string
    url: string
    description?: string
    image?: string | null
}>()

/** Search engines and social networks cut longer texts anywhere. */
const summary = computed(() => {
    const text = (props.description ?? '').replace(/\s+/g, ' ').trim()

    return text.length > 160
        ? `${text.slice(0, 159).replace(/\s\S*$/, '')}…`
        : text
})
</script>

<template>
    <Head :title="title">
        <link head-key="canonical" rel="canonical" :href="url" />
        <meta
            v-if="summary"
            head-key="description"
            name="description"
            :content="summary"
        />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta head-key="og:url" property="og:url" :content="url" />
        <meta
            v-if="summary"
            head-key="og:description"
            property="og:description"
            :content="summary"
        />
        <meta
            v-if="image"
            head-key="og:image"
            property="og:image"
            :content="image"
        />
    </Head>
</template>
