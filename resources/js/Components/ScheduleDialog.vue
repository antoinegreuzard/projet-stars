<script setup lang="ts">
import ConfirmDialog from '@/Components/ConfirmDialog.vue'
import FormField from '@/Components/FormField.vue'
import { formatLocalDateTime, t } from '@/i18n'
import type { DashboardStar } from '@/types'
import { useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'

const props = defineProps<{ star: DashboardStar }>()
const emit = defineEmits<{ saved: [] }>()

const page = usePage()
const dialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const field = ref<InstanceType<typeof FormField> | null>(null)
const form = useForm({ scheduled_for: '' })
const limits = ref({ min: '', max: '' })

/** What a date and time field expects: the time of the device, without its zone. */
const toField = (date: Date) =>
    new Date(date.getTime() - date.getTimezoneOffset() * 60_000)
        .toISOString()
        .slice(0, 16)

const chosen = computed(() => {
    const date = new Date(form.scheduled_for)
    return Number.isNaN(date.getTime()) ? null : date.toISOString()
})

/** Not while a year is being typed, when it goes through 2, 20 and 202. */
const isInRange = computed(
    () =>
        form.scheduled_for >= limits.value.min &&
        form.scheduled_for <= limits.value.max
)

form.transform(() => ({
    scheduled_for: chosen.value ?? '',
    seen: props.star.updated_at
}))

const open = () => {
    const nextMinute = new Date(Date.now() + 60_000)
    const inOneYear = new Date()
    // Like the server: in local time, a clock change could add an hour.
    inOneYear.setUTCFullYear(inOneYear.getUTCFullYear() + 1)
    limits.value = { min: toField(nextMinute), max: toField(inOneYear) }
    form.clearErrors()
    form.scheduled_for = props.star.scheduled_for
        ? toField(new Date(props.star.scheduled_for))
        : ''
    dialog.value?.open()
}

const save = () =>
    form.put(route('dashboard.stars.schedule.update', props.star.slug), {
        preserveScroll: true,
        onSuccess: () => {
            dialog.value?.close()
            emit('saved')
        },
        // Refused for another reason than the date: the page says why.
        onError: errors => {
            if (!errors.scheduled_for) dialog.value?.close()
            // The focus has the error read aloud.
            else void nextTick(() => field.value?.focus())
        }
    })

defineExpose({ open })
</script>

<template>
    <ConfirmDialog
        ref="dialog"
        :title="
            star.scheduled_for
                ? t('Change the date of publication')
                : t('Schedule the publication')
        "
        :confirm="star.scheduled_for ? t('Change the date') : t('Schedule')"
        variant="primary"
        :processing="form.processing"
        @confirm="save"
    >
        <p>
            {{
                star.status === 'draft'
                    ? t(
                          'The profile goes to review now, so its author can no longer change it. It becomes public by itself at that time.'
                      )
                    : t(
                          'The profile becomes public by itself at that time. Until then, it stays in review.'
                      )
            }}
        </p>
        <FormField
            id="scheduled_for"
            ref="field"
            v-model="form.scheduled_for"
            type="datetime-local"
            :label="t('Date and time')"
            :hint="t('In the time zone of your device.')"
            :min="limits.min"
            :max="limits.max"
            required
            :error="form.errors.scheduled_for"
        />
        <!-- The clock change may skip the chosen time: what will really happen is written in full. -->
        <p role="status" class="font-medium">
            <template v-if="chosen && isInRange">{{
                t('Publication on :date', { date: formatLocalDateTime(chosen) })
            }}</template>
        </p>
        <p v-if="page.props.demo" class="rounded-md bg-wing p-3">
            {{
                t(
                    'The demo falls asleep without visitors, then starts afresh. The profile is only published if the demo stays awake until then.'
                )
            }}
        </p>
    </ConfirmDialog>
</template>
