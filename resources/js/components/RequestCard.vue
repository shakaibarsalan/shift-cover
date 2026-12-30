<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { CoverRequest } from '../types';

const { request } = defineProps<{ request: CoverRequest }>();
const busy = ref(false);
const options = { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) };
const answer = (said: 'yes' | 'no') => router.post(`/cover/${request.id}/answer`, { answer: said }, options);
const takeBack = () => router.delete(`/cover/${request.id}`, options);
</script>

<template>
    <article class="flex flex-col gap-4 rounded-2xl bg-white p-5">
        <div>
            <h3 class="text-xl leading-snug font-bold text-balance">{{ request.label }}</h3>
            <p class="mt-1 text-soft">
                {{ request.mine ? 'You asked for cover' : `${request.asker} cannot come` }}<template v-if="request.reason">: {{ request.reason }}</template>
                <template v-if="request.skill"> ({{ request.skill }})</template>
            </p>
        </div>

        <ul v-if="request.asked.length" class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
            <li v-for="ask in request.asked" :key="ask.name" class="flex items-center gap-1.5" :class="ask.answer === 'no' && 'text-soft line-through'">
                <span class="size-2 rounded-full" :class="ask.answer === 'no' ? 'bg-line' : 'bg-early'" />
                {{ ask.name }}<span class="sr-only">{{ ask.answer === 'no' ? 'said no' : 'has not answered' }}</span>
            </li>
        </ul>
        <p v-else class="text-sm font-medium text-no">Nobody can take it. The manager has been told.</p>

        <div class="mt-auto">
            <button v-if="request.mine" type="button" class="button w-full border border-line hover:bg-paper" :disabled="busy" @click="takeBack">
                I can come after all
            </button>
            <p v-else-if="request.problems.length" class="rounded-xl bg-paper px-4 py-3 text-sm text-soft">
                Not for you: the rota says that you {{ request.problems.join(' and ').replace('already works', 'already work').replace('is not trained', 'are not trained') }}.
            </p>
            <div v-else class="flex gap-2">
                <button type="button" class="button flex-1 bg-yes text-white hover:bg-yes/90" :disabled="busy" @click="answer('yes')">I'll take it</button>
                <button
                    type="button"
                    class="button border border-line hover:bg-paper"
                    :disabled="busy || request.answer === 'no'"
                    @click="answer('no')"
                >
                    {{ request.answer === 'no' ? 'You said no' : 'No' }}
                </button>
            </div>
        </div>
    </article>
</template>
