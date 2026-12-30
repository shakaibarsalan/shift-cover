<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Shared } from '../types';

const { to, answer } = defineProps<{
    /** This page's own signed address. The answer goes to the same place. */
    to: string;
    name: string;
    team: string;
    shift: string;
    skill: string | null;
    asker: string;
    reason: string | null;
    answer: 'yes' | 'no' | null;
    closed: string | null;
}>();
const refused = computed(() => usePage<Shared>().props.errors.refused);
const busy = ref(false);
const say = (said: 'yes' | 'no') =>
    router.post(to, { answer: said }, { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
</script>

<template>
    <Head :title="shift" />
    <main class="grid min-h-dvh place-items-center px-4 py-10">
        <article class="w-full max-w-md rounded-3xl bg-white p-6 sm:p-8">
            <p class="text-soft">{{ team }}</p>
            <template v-if="answer === 'yes'">
                <h1 class="mt-6 text-3xl leading-tight font-extrabold tracking-tight text-balance">The shift is yours, {{ name }}</h1>
                <p class="mt-3 text-xl font-semibold">{{ shift }}</p>
                <p class="mt-6 rounded-xl bg-yes-soft px-4 py-3 text-yes">{{ asker }} and your manager know. Thank you!</p>
            </template>
            <template v-else>
                <h1 class="mt-6 text-3xl leading-tight font-extrabold tracking-tight text-balance">{{ closed ? 'This shift is taken care of' : `Can you work, ${name}?` }}</h1>
                <p class="mt-3 text-xl font-semibold">{{ shift }}</p>
                <p class="mt-1 text-soft">
                    <template v-if="closed">{{ closed }} Thank you anyway!</template>
                    <template v-else>{{ asker }} cannot come<template v-if="reason">: {{ reason }}</template><template v-if="skill"> ({{ skill }})</template></template>
                </p>
                <p v-if="refused && !closed" role="alert" class="mt-6 rounded-xl bg-no px-4 py-3 font-medium text-white">{{ refused }}</p>
                <div v-if="!closed" class="mt-8 space-y-2">
                    <button type="button" class="button min-h-14 w-full bg-yes text-lg text-white hover:bg-yes/90" :disabled="busy" @click="say('yes')">Yes, I'll take it</button>
                    <button type="button" class="button min-h-14 w-full border border-line text-lg hover:bg-paper" :disabled="busy || answer === 'no'" @click="say('no')">
                        {{ answer === 'no' ? 'You said no' : 'No, sorry' }}
                    </button>
                    <p v-if="answer === 'no'" class="pt-2 text-center text-sm text-soft">You can still change your mind while the shift is open.</p>
                </div>
            </template>
        </article>
    </main>
</template>
