<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import UiButton from '@/components/UiButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Language, TaskType } from '@/types';

defineProps<{ hasWords: boolean }>();

const languages = [
    { value: 'both' as const, label: 'Both' },
    { value: 'en' as const, label: 'English' },
    { value: 'nl' as const, label: 'Dutch' },
];
const language = ref<Language | 'both'>('both');
const busy = ref(false);

const page = usePage();
const problem = computed(() => page.props.errors.practice);

type Chip = { text: string; look: 'sun' | 'paper' | 'plain' | 'gap' };
const looks = {
    sun: 'rounded-lg bg-sun text-on-sun px-3.5 py-2',
    paper: 'rounded-lg bg-paper px-3.5 py-2',
    plain: '',
    gap: 'h-9 w-[76px] rounded-lg bg-sun',
};
const tasks: { type: TaskType; title: string; text: string; example: Chip[] }[] = [
    {
        type: 'translate',
        title: 'Translate the word',
        text: 'See a word and write it in Russian',
        example: [
            { text: 'vergadering', look: 'sun' },
            { text: 'совещание', look: 'paper' },
        ],
    },
    {
        type: 'build',
        title: 'Build the sentence',
        text: 'Put mixed words in the right order',
        example: ['morgen', 'ik', 'heb'].map((text) => ({ text, look: 'sun' })),
    },
    {
        type: 'question',
        title: 'Write the question',
        text: 'Read a sentence and ask about it',
        example: [{ text: 'What did she …?', look: 'sun' }],
    },
    {
        type: 'gap',
        title: 'Fill the gap',
        text: 'Choose the word that is missing',
        example: [
            { text: 'The train has a', look: 'plain' },
            { text: '', look: 'gap' },
        ],
    },
    {
        type: 'article',
        title: 'De or het',
        text: 'Dutch only: choose the article',
        example: [
            { text: 'de', look: 'sun' },
            { text: 'het', look: 'sun' },
            { text: 'huis', look: 'plain' },
        ],
    },
];

function start(type: TaskType | null) {
    router.post(
        '/practice',
        { type, language: language.value === 'both' ? null : language.value },
        { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) },
    );
}
</script>

<template>
    <AppLayout title="Practice" active="practice">
        <section class="px-screen bg-blue py-[clamp(28px,3.6vw,48px)] text-white">
            <div class="mx-auto flex max-w-[1168px] flex-wrap items-center justify-between gap-x-10 gap-y-6">
                <div class="min-w-0 flex-[1_1_320px]">
                    <h1 class="font-display text-[clamp(28px,3.4vw,44px)] leading-[1.12] font-semibold">Practise your words</h1>
                    <p class="mt-3 max-w-[46ch] text-lg">
                        A short round mixes all five tasks. AI checks each answer and explains your mistakes.
                    </p>
                </div>
                <div v-if="hasWords" class="flex flex-col items-start gap-3.5">
                    <SegmentedControl v-model="language" label="Language" tone="blue" :options="languages" />
                    <UiButton variant="sun" size="xl" class="text-lg focus-visible:outline-white" :busy="busy" @click="start(null)"
                        >Start a mixed round</UiButton
                    >
                </div>
            </div>
        </section>

        <main class="px-screen mx-auto w-full max-w-[1280px] pt-8 pb-14">
            <div v-if="!hasWords" class="rounded-[14px] bg-paper px-6 py-10 text-center">
                <h2 class="text-2xl font-bold">There is nothing to practise yet</h2>
                <p class="mt-1.5 mb-5 text-lg">Tasks are made from your own words. Add a few words first.</p>
                <UiButton href="/words/create">Add word</UiButton>
            </div>
            <template v-else>
                <p v-if="problem" role="alert" class="mb-6 rounded-xl bg-almost-soft px-5 py-4 text-almost">{{ problem }}</p>
                <h2 class="mb-1.5 text-2xl font-bold">Or choose one task</h2>
                <button
                    v-for="task in tasks"
                    :key="task.type"
                    type="button"
                    :disabled="busy"
                    class="flex w-full flex-wrap items-center gap-x-7 gap-y-2 border-b border-line py-[18px] text-left last:border-0 hover:text-link"
                    @click="start(task.type)"
                >
                    <span class="min-w-0 flex-[1_1_300px]">
                        <strong class="block text-xl">{{ task.title }}</strong>
                        <span class="text-muted">{{ task.text }}</span>
                    </span>
                    <span aria-hidden="true" class="flex flex-[1_1_300px] flex-wrap items-center gap-2 font-semibold text-ink">
                        <span v-for="(chip, index) in task.example" :key="index" :class="looks[chip.look]">{{ chip.text }}</span>
                    </span>
                </button>
            </template>
        </main>
    </AppLayout>
</template>
