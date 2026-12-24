<script setup lang="ts">
import { ref } from 'vue';
import LangBadge from '@/components/LangBadge.vue';
import FormField from '@/components/FormField.vue';
import UiButton from '@/components/UiButton.vue';
import type { PracticeTask, TaskState } from '@/types';
import TaskFeedback from './TaskFeedback.vue';

const props = defineProps<{ task: PracticeTask<'translate'>; state: TaskState }>();
const emit = defineEmits<{ check: [answer: string]; show: []; retry: [] }>();

const answer = ref((props.state.feedback?.answer as string | null) ?? '');
function retry() {
    answer.value = '';
    emit('retry');
}
</script>

<template>
    <section class="px-screen bg-sun py-[clamp(28px,5vw,64px)]">
        <div class="mx-auto flex max-w-[760px] flex-col items-start gap-4">
            <h1 class="text-xl font-semibold">Translate this word into Russian</h1>
            <div class="flex max-w-full flex-wrap items-center gap-x-[18px] gap-y-3">
                <span
                    :lang="task.prompt.language"
                    class="max-w-full font-display text-[clamp(32px,5.2vw,64px)] leading-[1.1] font-semibold [overflow-wrap:anywhere]"
                    >{{ task.prompt.word }}</span
                >
                <LangBadge :language="task.prompt.language" solid />
            </div>
            <p v-if="task.prompt.sentence" :lang="task.prompt.language" class="text-lg">{{ task.prompt.sentence }}</p>
        </div>
    </section>
    <main class="px-screen flex-1 pt-[clamp(24px,3vw,40px)] pb-12">
        <form novalidate class="mx-auto flex max-w-[760px] flex-col gap-[18px]" @submit.prevent="!state.feedback && emit('check', answer)">
            <FormField v-slot="{ control }" id="answer" label="Your translation" :error="state.error">
                <input
                    v-model="answer"
                    v-bind="control"
                    lang="ru"
                    autocomplete="off"
                    maxlength="300"
                    :readonly="!!state.feedback"
                    class="field min-h-[60px] rounded-xl border-2 border-ink px-[18px] text-[22px] font-semibold"
                />
            </FormField>
            <TaskFeedback v-if="state.feedback" :feedback="state.feedback">
                <p class="mt-2.5">
                    <span class="text-[#4a4a5e]">Best translation:</span> <strong lang="ru">{{ state.feedback.corrected }}</strong>
                </p>
            </TaskFeedback>
            <slot name="problem" />
            <div class="flex flex-wrap gap-3">
                <template v-if="state.feedback">
                    <UiButton id="next-task" :href="state.nextHref" size="xl">{{ state.nextLabel }}</UiButton>
                    <UiButton variant="paper" size="xl" @click="retry">Try again</UiButton>
                </template>
                <template v-else>
                    <UiButton type="submit" size="xl" :busy="state.busy">{{ state.busy ? 'Checking…' : 'Check with AI' }}</UiButton>
                    <UiButton variant="paper" size="xl" :busy="state.busy" @click="emit('show')">Show answer</UiButton>
                </template>
            </div>
        </form>
    </main>
</template>
