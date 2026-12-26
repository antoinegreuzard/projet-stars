<script setup lang="ts">
import { t } from '@/i18n'
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
import { computed } from 'vue'

const props = defineProps<{ status: number }>()

const message = computed(() =>
    props.status === 403
        ? {
              title: t('You cannot open this page'),
              text: t(
                  'It belongs to someone else, is not published yet, or is turned off here.'
              )
          }
        : {
              title: t('This page does not exist'),
              text: t(
                  'The profile may have been deleted, or the address is wrong.'
              )
          }
)
</script>

<template>
    <AppLayout>
        <Head :title="message.title" />
        <h1 class="text-4xl sm:text-6xl">{{ message.title }}</h1>
        <p class="mt-4 text-lg">{{ message.text }}</p>
        <Link :href="route('home')" class="text-link mt-6 inline-block">{{
            t('Browse the stars')
        }}</Link>
    </AppLayout>
</template>
