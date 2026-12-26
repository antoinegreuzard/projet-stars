import { router } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref } from 'vue'

/** A quick answer shows no skeleton: it would only flash. */
const DELAY = 200

/** True while the current page waits for another version of its list: a search, a filter or a page change. */
export const useListLoading = () => {
    const loading = ref(false)
    let timer: ReturnType<typeof setTimeout> | undefined
    let stopListening: (() => void)[] = []

    const stop = () => {
        clearTimeout(timer)
        timer = undefined
        loading.value = false
    }

    onMounted(() => {
        stopListening = [
            router.on('start', ({ detail: { visit } }) => {
                if (
                    visit.method !== 'get' ||
                    visit.url.pathname !== window.location.pathname
                ) {
                    stop()
                } else {
                    timer ??= setTimeout(() => (loading.value = true), DELAY)
                }
            }),
            router.on('finish', ({ detail: { visit } }) => {
                // The visit that interrupted this one takes over, so the skeleton does not blink while typing.
                if (!visit.interrupted) stop()
            })
        ]
    })
    onBeforeUnmount(() => {
        stop()
        stopListening.forEach(remove => remove())
    })

    return loading
}
