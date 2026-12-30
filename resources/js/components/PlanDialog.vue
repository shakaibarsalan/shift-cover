<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import type { Rota } from '../types';

const { rota, person, date } = defineProps<{ rota: Rota; person: number | null; date: string }>();
const emit = defineEmits<{ close: [] }>();
const dialog = ref<HTMLDialogElement>();
const form = useForm({ person: person ?? rota.people[0]?.id, date, from: '07:00', to: '15:00', skill: null as number | null });
onMounted(() => dialog.value?.showModal());
const usual = [
    { name: 'Early', from: '07:00', to: '15:00' },
    { name: 'Late', from: '14:00', to: '22:00' },
    { name: 'Night', from: '22:00', to: '07:00' },
];
const save = () => form.post('/shifts', { preserveScroll: true, onSuccess: () => dialog.value?.close() });
</script>

<template>
    <dialog ref="dialog" class="m-auto w-[min(28rem,calc(100vw-2rem))] rounded-2xl p-6 text-ink backdrop:bg-ink/50" aria-labelledby="plan-title" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="save">
            <h2 id="plan-title" class="text-2xl font-bold">Add a shift</h2>
            <label class="block">
                <span class="mb-1 block font-medium">Who</span>
                <select v-model="form.person" class="field">
                    <option v-for="one in rota.people" :key="one.id" :value="one.id">{{ one.name }}</option>
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block font-medium">Day it starts</span>
                <input v-model="form.date" type="date" class="field" required />
            </label>
            <div class="flex gap-2">
                <button
                    v-for="kind in usual"
                    :key="kind.name"
                    type="button"
                    class="button flex-1 border border-line px-2 hover:bg-paper"
                    :class="form.from === kind.from && form.to === kind.to && 'border-ink bg-paper'"
                    :aria-pressed="form.from === kind.from && form.to === kind.to"
                    @click="Object.assign(form, { from: kind.from, to: kind.to })"
                >
                    {{ kind.name }}
                </button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label><span class="mb-1 block font-medium">From</span><input v-model="form.from" type="time" class="field" required /></label>
                <label><span class="mb-1 block font-medium">To</span><input v-model="form.to" type="time" class="field" required /></label>
            </div>
            <label v-if="rota.team.skills.length" class="block">
                <span class="mb-1 block font-medium">Only for somebody trained as</span>
                <select v-model="form.skill" class="field">
                    <option :value="null">Anybody</option>
                    <option v-for="skill in rota.team.skills" :key="skill.id" :value="skill.id">{{ skill.name }}</option>
                </select>
            </label>
            <p v-for="error in form.errors" :key="error" role="alert" class="font-medium text-no">{{ error }}</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="button hover:bg-paper" @click="dialog?.close()">Cancel</button>
                <button class="button bg-ink text-white hover:bg-ink/90" :disabled="form.processing">Add the shift</button>
            </div>
        </form>
    </dialog>
</template>
