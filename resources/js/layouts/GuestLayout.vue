<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ThemeToggle from '@/components/ThemeToggle.vue';

defineProps<{ title: string }>();

const cards = [
    { text: 'ik', class: 'bg-raised -rotate-3' },
    { text: 'learn', class: 'bg-blue text-white rotate-2' },
    { text: 'elke dag', class: 'bg-raised -rotate-1' },
    { text: 'new', class: 'bg-raised rotate-2' },
    { text: 'woorden', class: 'bg-orange text-white -rotate-2' },
];
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen flex-wrap">
        <section
            class="flex min-w-0 flex-[1_1_340px] flex-col justify-between gap-10 bg-panel p-[clamp(24px,4vw,56px)]"
        >
            <div class="flex items-center justify-between gap-4">
                <div class="font-display text-xl font-semibold">Woordbank</div>
                <ThemeToggle />
            </div>
            <div
                aria-hidden="true"
                class="flex max-w-[520px] flex-wrap gap-x-3 gap-y-3.5 font-display text-[clamp(22px,2.7vw,34px)] leading-[1.2] font-medium"
            >
                <span
                    v-for="card in cards"
                    :key="card.text"
                    class="rounded-[10px] px-5 py-3.5 shadow-[0_4px_0_var(--color-sun-shadow)]"
                    :class="card.class"
                    >{{ card.text }}</span
                >
            </div>
            <div class="flex max-w-[460px] flex-col gap-3">
                <h1 class="font-display text-[clamp(28px,3.2vw,42px)] leading-[1.12] font-semibold">
                    Your English and Dutch words in one place
                </h1>
                <p class="text-lg">Save new words with your own translation, then practise them in short tasks checked by AI.</p>
            </div>
        </section>
        <main class="flex min-w-0 flex-[1_1_340px] items-center justify-center p-[clamp(24px,4vw,56px)]">
            <div class="flex w-full max-w-[420px] flex-col gap-6"><slot /></div>
        </main>
    </div>
</template>
