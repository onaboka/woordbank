<script setup lang="ts">
import { ref } from 'vue';
import UiButton from '@/components/UiButton.vue';
import type { PracticeTask, TaskState } from '@/types';
import TaskFeedback from './TaskFeedback.vue';

const props = defineProps<{ task: PracticeTask<'gap'>; state: TaskState }>();
const emit = defineEmits<{ check: [answer: string] }>();

const pick = ref((props.state.feedback?.answer as string | undefined) ?? '');
</script>

<template>
    <section class="px-screen bg-panel py-[clamp(28px,5vw,64px)]">
        <div class="mx-auto flex max-w-[860px] flex-col items-start gap-[18px]">
            <h1 class="text-xl font-semibold">Choose the missing word</h1>
            <p
                :lang="task.prompt.language"
                class="max-w-full font-display text-[clamp(26px,3.6vw,44px)] leading-[1.5] font-semibold [overflow-wrap:anywhere]"
            >
                {{ task.prompt.before
                }}<span
                    class="inline-block min-h-[1.3em] max-w-full min-w-[150px] rounded-[10px] bg-raised px-3.5 text-center align-bottom leading-[1.3] text-link shadow-[0_4px_0_var(--color-sun-shadow)]"
                    ><span v-if="!pick" class="sr-only">missing word</span>{{ pick }}</span
                >{{ task.prompt.after }}
            </p>
        </div>
    </section>
    <main class="px-screen flex-1 pt-[clamp(24px,3vw,40px)] pb-12">
        <div class="mx-auto flex max-w-[860px] flex-col gap-[22px]">
            <div role="group" aria-label="Words" class="grid grid-cols-2 gap-3">
                <button
                    v-for="option in task.prompt.options"
                    :key="option"
                    type="button"
                    :lang="task.prompt.language"
                    :aria-pressed="pick === option"
                    :disabled="!!state.feedback || state.busy"
                    class="min-h-[72px] min-w-0 rounded-xl border-2 px-3 text-xl font-semibold [overflow-wrap:anywhere]"
                    :class="pick === option ? 'border-blue bg-blue-soft' : 'border-field bg-surface'"
                    @click="pick = option"
                >
                    {{ option }}
                </button>
            </div>
            <TaskFeedback v-if="state.feedback" :feedback="state.feedback" />
            <p v-if="state.error" role="alert" class="font-medium text-danger">{{ state.error }}</p>
            <div class="flex flex-wrap gap-3">
                <UiButton v-if="state.feedback" id="next-task" :href="state.nextHref" size="xl">{{ state.nextLabel }}</UiButton>
                <UiButton v-else size="xl" :disabled="!pick" :busy="state.busy" @click="emit('check', pick)">Check</UiButton>
            </div>
        </div>
    </main>
</template>
