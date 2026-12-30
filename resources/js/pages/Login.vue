<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '' });
const strips = [
    { tone: 'tone-early', left: 4, width: 17 },
    { tone: 'tone-late', left: 33, width: 17 },
    { tone: 'tone-night', left: 64, width: 19 },
];
</script>

<template>
    <Head title="Log in" />
    <main class="grid min-h-dvh place-items-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="relative mb-8 h-12" aria-hidden="true">
                <span v-for="(strip, i) in strips" :key="strip.tone" class="strip absolute inset-y-0" :class="strip.tone" :data-open="i === 1" :style="{ left: `${strip.left}%`, width: `${strip.width * 1.6}%` }" />
            </div>
            <h1 class="text-4xl font-extrabold tracking-tight">Shift Cover</h1>
            <p class="mt-2 text-lg text-soft">Somebody cannot come. Who can?</p>
            <form class="mt-8 space-y-4" @submit.prevent="form.post('/login', { onError: () => form.reset('password') })">
                <label class="block">
                    <span class="mb-1 block font-medium">Email</span>
                    <input v-model="form.email" type="email" class="field" autocomplete="username" required autofocus />
                </label>
                <label class="block">
                    <span class="mb-1 block font-medium">Password</span>
                    <input v-model="form.password" type="password" class="field" autocomplete="current-password" required />
                </label>
                <p v-if="form.errors.email" role="alert" class="font-medium text-no">{{ form.errors.email }}</p>
                <button class="button w-full bg-ink text-white hover:bg-ink/90" :disabled="form.processing">Log in</button>
            </form>
        </div>
    </main>
</template>
