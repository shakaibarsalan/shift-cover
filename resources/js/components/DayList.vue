<script setup lang="ts">
import { computed } from 'vue';
import { tone } from '../time';
import type { Rota, Shift } from '../types';

/** The same week for a narrow screen, day by day. */
const { rota, me, selected } = defineProps<{ rota: Rota; me: number; selected: Shift | null }>();
const emit = defineEmits<{ select: [shift: Shift] }>();
const days = computed(() => rota.week.days.map((day) => ({ ...day, shifts: rota.shifts.filter((shift) => shift.date === day.date) })));
const nameOf = (id: number | null) => rota.people.find((person) => person.id === id)?.name ?? 'Nobody';
</script>

<template>
    <ol class="space-y-6">
        <li v-for="day in days" :key="day.date">
            <h3 class="mb-2 text-lg font-bold">
                {{ day.name }} {{ day.number }}<span v-if="day.today" class="ml-2 rounded-lg bg-ink px-2 py-0.5 text-sm text-white">Today</span>
            </h3>
            <p v-if="!day.shifts.length" class="text-soft">Nobody works.</p>
            <ul class="space-y-1.5">
                <li v-for="shift in day.shifts" :key="shift.id">
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl bg-white p-1.5 pr-4 text-left"
                        :class="selected?.id === shift.id && 'ring-3 ring-ink'"
                        :aria-pressed="selected?.id === shift.id"
                        @click="emit('select', shift)"
                    >
                        <span
                            class="strip w-32 shrink-0 py-2.5 text-center text-sm font-bold tabular-nums"
                            :class="tone(shift.from)"
                            :data-open="shift.needsCover"
                            :data-over="shift.over"
                        >
                            {{ shift.from }} to {{ shift.to }}
                        </span>
                        <span class="min-w-0 truncate" :class="shift.person === me && 'font-bold'">{{ shift.person === me ? 'You' : nameOf(shift.person) }}</span>
                        <span v-if="shift.needsCover" class="ml-auto shrink-0 text-sm font-semibold text-no">Needs cover</span>
                        <span v-else-if="shift.skill" class="ml-auto shrink-0 text-sm text-soft">{{ shift.skill }}</span>
                    </button>
                </li>
            </ul>
        </li>
    </ol>
</template>
