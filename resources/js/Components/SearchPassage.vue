<script setup lang="ts">
import { language } from '@/i18n'
import type { Passage } from '@/types'
import { computed } from 'vue'

const props = defineProps<{ passages: Passage[] }>()

/** Chosen here, not by the server: the back button restores a page loaded in the previous language. */
const passage = computed(
    () =>
        props.passages.find(passage => passage.language === language.value) ??
        props.passages[0]
)
</script>

<!-- first-load.blade.php draws the same text, to keep its room. -->
<template>
    <p v-if="passage" :lang="passage.language" class="search-passage">
        <template v-for="(part, index) in passage.parts" :key="index"
            ><mark v-if="part.marked">{{ part.text }}</mark
            ><template v-else>{{ part.text }}</template></template
        >
    </p>
</template>
