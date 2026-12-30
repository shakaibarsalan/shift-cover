<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Board from '../components/Board.vue';
import DayList from '../components/DayList.vue';
import Notice from '../components/Notice.vue';
import PlanDialog from '../components/PlanDialog.vue';
import RequestCard from '../components/RequestCard.vue';
import ShiftTray from '../components/ShiftTray.vue';
import type { Candidates, Rota, Shared, Shift } from '../types';

const rota = defineProps<Rota>();
const me = computed(() => usePage<Shared>().props.me!);
const selectedId = ref<number | null>(null);
const selected = computed(() => rota.shifts.find((shift) => shift.id === selectedId.value) ?? null);
const candidates = ref<Candidates | null>(null);
const planning = ref<{ person: number | null; date: string } | null>(null);

function select(shift: Shift) {
    selectedId.value = selectedId.value === shift.id ? null : shift.id;
}

watch(selectedId, async (id) => {
    candidates.value = null;
    if (id === null || selected.value?.over) return;
    const answer = await fetch(`/shifts/${id}/candidates`, { headers: { Accept: 'application/json' } });
    // By now somebody may have clicked on another shift.
    if (answer.ok && selectedId.value === id) candidates.value = await answer.json();
});
</script>

<template>
    <Head title="Rota" />
    <Notice />
    <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6" :class="selected ? 'pb-56' : 'pb-16'">
        <header class="flex items-center justify-between gap-4">
            <p class="text-lg font-bold">{{ team.name }}</p>
            <div class="flex items-center gap-4">
                <span class="hidden text-soft sm:inline">{{ me.name }}</span>
                <Link href="/logout" method="post" as="button" class="font-medium underline underline-offset-4">Log out</Link>
            </div>
        </header>

        <section class="mt-8" aria-labelledby="open-title">
            <h2 id="open-title" class="mb-4 text-xl font-bold">
                {{ requests.length === 0 ? 'Every shift is covered' : requests.length === 1 ? 'One shift needs cover' : `${requests.length} shifts need cover` }}
            </h2>
            <div v-if="requests.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <RequestCard v-for="request in requests" :key="request.id" :request="request" />
            </div>
        </section>

        <section class="mt-10" aria-labelledby="week-title">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 id="week-title" class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ week.label }}</h1>
                <div class="flex flex-wrap gap-2">
                    <button v-if="me.manager" type="button" class="button bg-ink text-white hover:bg-ink/90" @click="planning = { person: null, date: week.start }">
                        Add a shift
                    </button>
                    <nav class="flex gap-2" aria-label="Week">
                        <Link :href="`/?week=${week.previous}`" preserve-scroll class="button bg-white hover:bg-line">Earlier</Link>
                        <Link href="/" preserve-scroll class="button bg-white hover:bg-line">This week</Link>
                        <Link :href="`/?week=${week.next}`" preserve-scroll class="button bg-white hover:bg-line">Later</Link>
                    </nav>
                </div>
            </div>
            <Board
                class="max-lg:hidden"
                :rota="rota"
                :me="me.id"
                :selected="selected"
                :candidates="candidates"
                :can-plan="me.manager"
                @select="select"
                @plan="(person, date) => (planning = { person, date })"
            />
            <DayList class="lg:hidden" :rota="rota" :me="me.id" :selected="selected" @select="select" />
        </section>
    </div>

    <ShiftTray
        v-if="selected"
        :key="selected.id"
        :shift="selected"
        :person="people.find((person) => person.id === selected?.person)"
        :candidates="candidates"
        :mine="selected.person === me.id"
        :manager="me.manager"
        :rest="team.rest"
        @close="selectedId = null"
    />
    <PlanDialog v-if="planning" :rota="rota" :person="planning.person" :date="planning.date" @close="planning = null" />
</template>
