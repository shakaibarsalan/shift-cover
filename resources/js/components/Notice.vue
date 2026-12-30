<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import type { Shared } from '../types';

/** What the server said to the last click, good or bad. */
const page = usePage<Shared>();
const message = computed(() => page.props.errors.refused ?? page.props.said);
const bad = computed(() => Boolean(page.props.errors.refused));
const shown = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => page.props,
    () => {
        clearTimeout(timer);
        shown.value = Boolean(message.value);
        // A refusal stays until it is closed: it says why the shift is not yours.
        if (message.value && !bad.value) timer = setTimeout(() => (shown.value = false), 7000);
    },
    { immediate: true },
);
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed inset-x-0 top-4 z-30 flex justify-center px-4">
        <div
            v-if="shown"
            class="pointer-events-auto flex max-w-xl items-start gap-4 rounded-2xl px-5 py-3.5 font-medium text-white shadow-lg"
            :class="bad ? 'bg-no' : 'bg-yes'"
        >
            <p>{{ message }}</p>
            <button type="button" class="-mr-1 shrink-0 font-semibold underline underline-offset-4" @click="shown = false">Close</button>
        </div>
    </div>
</template>
