<script setup lang="ts">
import { computed } from 'vue';
import { place, short, tone } from '../time';
import type { Candidates, Rota, Shift } from '../types';

/**
 * The week as one line of 168 hours for each person. A night shift runs over midnight as it does in life, and
 * the free space between two strips is the rest somebody gets.
 */
const { rota, me, selected, candidates, canPlan } = defineProps<{
    rota: Rota;
    me: number;
    selected: Shift | null;
    candidates: Candidates | null;
    canPlan: boolean;
}>();
const emit = defineEmits<{ select: [shift: Shift]; plan: [person: number, date: string] }>();

const percent = (hours: number) => `${(hours / 168) * 100}%`;
const box = (start: number, end: number) => ({ left: percent(start), width: percent(end - start) });
const strips = computed(() => rota.shifts.map((shift) => ({ shift, ...place(shift, rota.week.start) })));
/** The selected shift and the rest it needs on both sides. A strip inside it is in the way. */
const band = computed(() => {
    if (!selected) return null;
    const { start, end } = place(selected, rota.week.start);
    return { shift: box(start, end), rest: box(start - rota.team.rest, end + rota.team.rest) };
});
const verdict = (person: number) => candidates?.people?.find((candidate) => candidate.id === person)?.problems;
const describe = (shift: Shift, name: string) =>
    `${name}, ${shift.date}, ${shift.from} to ${shift.to}${shift.skill ? `, ${shift.skill}` : ''}${shift.needsCover ? ', needs cover' : ''}`;
</script>

<template>
    <div class="overflow-hidden rounded-2xl bg-white">
        <div class="grid grid-cols-[13rem_1fr] border-b border-line">
            <div />
            <div class="grid grid-cols-7">
                <div v-for="day in rota.week.days" :key="day.date" class="flex items-baseline gap-1.5 border-l border-line px-3 py-3">
                    <span class="text-soft" :class="day.today && 'text-ink'">{{ day.name }}</span>
                    <span class="text-lg font-bold" :class="day.today && 'rounded-lg bg-ink px-1.5 text-white'">{{ day.number }}</span>
                </div>
            </div>
        </div>

        <ul aria-label="Everybody's week">
            <li
                v-for="person in rota.people"
                :key="person.id"
                class="grid grid-cols-[13rem_1fr] border-b border-line last:border-0"
                :class="person.id === me && 'bg-paper/70'"
            >
                <div class="px-5 py-3" :class="verdict(person.id)?.length ? 'text-soft' : ''">
                    <p class="truncate leading-tight font-semibold">{{ person.name }}<span v-if="person.id === me" class="font-normal text-soft"> (you)</span></p>
                    <p v-if="verdict(person.id)" class="mt-0.5 text-xs leading-snug" :class="verdict(person.id)?.length ? '' : 'font-semibold text-yes'">
                        {{ verdict(person.id)?.join(' and ') || 'can take it' }}
                    </p>
                    <p v-else class="mt-1.5 flex items-center gap-2 text-xs text-soft">
                        <span class="h-1 w-20 overflow-hidden rounded-full bg-line">
                            <span class="block h-full rounded-full bg-ink" :style="{ width: `${Math.min(100, (person.hours / rota.team.hours) * 100)}%` }" />
                        </span>
                        {{ person.hours }} of {{ rota.team.hours }} h
                    </p>
                </div>

                <div class="relative min-h-17 overflow-hidden">
                    <div class="absolute inset-0 grid grid-cols-7">
                        <template v-for="day in rota.week.days" :key="day.date">
                            <button
                                v-if="canPlan"
                                type="button"
                                class="border-l border-line hover:bg-early/15"
                                :aria-label="`Add a shift for ${person.name} on ${day.name} ${day.number}`"
                                @click="emit('plan', person.id, day.date)"
                            />
                            <span v-else class="border-l border-line" />
                        </template>
                    </div>
                    <template v-if="band">
                        <div class="pointer-events-none absolute inset-y-0 bg-night/8" :style="band.rest" />
                        <div class="pointer-events-none absolute inset-y-0 bg-night/12" :style="band.shift" />
                    </template>
                    <template v-for="{ shift, start, end } in strips" :key="shift.id">
                        <button
                            v-if="shift.person === person.id"
                            type="button"
                            class="strip absolute inset-y-2.5 flex flex-col items-center justify-center overflow-hidden text-sm leading-none font-bold transition-shadow"
                            :class="[tone(shift.from), selected?.id === shift.id && 'ring-3 ring-ink']"
                            :style="box(start, end)"
                            :data-open="shift.needsCover"
                            :data-over="shift.over"
                            :aria-label="describe(shift, person.name)"
                            :aria-pressed="selected?.id === shift.id"
                            @click="emit('select', shift)"
                        >
                            <!-- For a night shift from the Sunday before only the end is in view. -->
                            <template v-if="start >= 0">
                                <span>{{ short(shift.from) }}</span>
                                <span class="mt-1 opacity-75">{{ short(shift.to) }}</span>
                            </template>
                        </button>
                    </template>
                </div>
            </li>
        </ul>
    </div>
</template>
