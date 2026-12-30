<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Candidates, Person, Shift } from '../types';

/** What can be done with the selected shift. At the bottom, so that the rota above stays in view. */
const { shift, person, candidates, mine, manager } = defineProps<{
    shift: Shift;
    person: Person | undefined;
    candidates: Candidates | null;
    mine: boolean;
    manager: boolean;
    rest: number;
}>();
const emit = defineEmits<{ close: [] }>();
const reason = ref('');
const busy = ref(false);
const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
    onSuccess: () => emit('close'),
};
const day = computed(() => new Date(`${shift.date}T12:00`).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }));
const others = computed(() => {
    if (!candidates) return 'Looking who could take it';
    if (candidates.can === 0) return 'Nobody else can take this shift';
    return `${candidates.can} of ${candidates.of} colleagues can take it`;
});
const ask = () => router.post(`/shifts/${shift.id}/cover`, { reason: reason.value }, options);
const remove = () => router.delete(`/shifts/${shift.id}`, options);
</script>

<template>
    <section aria-label="Selected shift" class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white shadow-[0_-8px_30px_rgb(26_29_58/0.12)]">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
            <div class="min-w-0 grow basis-60">
                <h2 class="text-lg leading-tight font-bold">{{ day }}, {{ shift.from }} to {{ shift.to }}</h2>
                <p class="text-soft">
                    {{ mine ? 'Your shift' : person?.name }}<template v-if="shift.skill">, {{ shift.skill }}</template>
                    <template v-if="!shift.over">. {{ others }}.</template>
                    <span class="max-lg:hidden"> The shaded part is the shift with {{ rest }} hours of rest on both sides.</span>
                </p>
            </div>
            <form v-if="mine && !shift.over && !shift.needsCover" class="flex grow basis-96 flex-wrap gap-2" @submit.prevent="ask">
                <label class="grow basis-48">
                    <span class="sr-only">Why, if you want to say it</span>
                    <input v-model="reason" class="field" maxlength="200" placeholder="Why, if you want to say it" />
                </label>
                <button class="button grow bg-ink text-white hover:bg-ink/90 sm:grow-0" :disabled="busy">I cannot come</button>
            </form>
            <div class="flex gap-2">
                <button v-if="manager && !shift.over" type="button" class="button text-no hover:bg-paper" :disabled="busy" @click="remove">Remove</button>
                <button type="button" class="button border border-line hover:bg-paper" @click="emit('close')">Close</button>
            </div>
        </div>
    </section>
</template>
