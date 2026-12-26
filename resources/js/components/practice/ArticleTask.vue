<script setup lang="ts">
import { computed } from 'vue';
import UiButton from '@/components/UiButton.vue';
import type { Article, PracticeTask, TaskState } from '@/types';

const props = defineProps<{ task: PracticeTask<'article'>; state: TaskState }>();
const emit = defineEmits<{ check: [answer: Article] }>();

const correct = computed(() => props.state.feedback?.verdict === 'correct');
const articles = [
    { value: 'de' as const, class: 'bg-orange' },
    { value: 'het' as const, class: 'bg-blue' },
];
const isRight = (article: Article) => props.state.feedback?.corrected.startsWith(`${article} `);
</script>

<template>
    <section class="bg-panel px-4 py-[clamp(24px,3.4vw,44px)] text-center">
        <h1 class="text-xl font-semibold">Which article is correct?</h1>
        <p lang="nl" class="mt-3.5 mb-1.5 font-display text-[clamp(38px,6vw,76px)] leading-[1.1] font-semibold [overflow-wrap:anywhere]">
            {{ state.feedback?.corrected ?? `… ${task.prompt.word}` }}
        </p>
        <p lang="ru" class="text-lg">{{ task.prompt.translation }}</p>
    </section>
    <main class="flex flex-1 flex-col">
        <div role="group" aria-label="Articles" class="grid min-h-[240px] flex-1 grid-cols-2">
            <button
                v-for="article in articles"
                :key="article.value"
                type="button"
                lang="nl"
                :aria-pressed="state.feedback?.answer === article.value"
                :disabled="!!state.feedback || state.busy"
                class="font-display text-[clamp(40px,6vw,80px)] font-semibold text-white transition-opacity focus-visible:outline-white focus-visible:-outline-offset-[6px]"
                :class="[article.class, state.feedback && !isRight(article.value) && 'opacity-35']"
                @click="emit('check', article.value)"
            >
                {{ article.value }}
            </button>
        </div>
        <div
            role="status"
            class="px-screen flex min-h-[150px] flex-wrap items-center justify-between gap-x-8 gap-y-4 py-6"
            :class="state.feedback && (correct ? 'bg-correct-soft' : 'bg-wrong-soft')"
        >
            <div class="max-w-[700px] min-w-0 flex-[1_1_300px]">
                <strong class="text-xl" :class="state.feedback && (correct ? 'text-correct' : 'text-wrong')">
                    <template v-if="!state.feedback">Tap de or het</template>
                    <template v-else-if="correct">Correct: {{ state.feedback.corrected }}</template>
                    <template v-else>Not correct. It is {{ state.feedback.corrected }}</template>
                </strong>
                <p class="mt-1">{{ state.error ?? state.feedback?.explanation ?? 'Learn the article together with the word.' }}</p>
            </div>
            <UiButton v-if="state.feedback" id="next-task" :href="state.nextHref" size="xl">{{ state.nextLabel }}</UiButton>
        </div>
    </main>
</template>
