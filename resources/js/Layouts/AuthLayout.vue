<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'

defineProps<{ title: string; intro?: string; status?: string }>()
</script>

<template>
    <AppLayout>
        <Head :title="title" />
        <div class="mx-auto max-w-md">
            <h1 class="text-3xl">{{ title }}</h1>
            <p v-if="intro" class="mt-3 text-velvet-soft">{{ intro }}</p>
            <p
                v-if="status"
                role="status"
                class="mt-6 rounded-md bg-gel-sport p-3 font-medium"
            >
                {{ status }}
            </p>
            <div class="mt-8"><slot /></div>
        </div>
    </AppLayout>
</template>
