<script setup lang="ts">
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import LangBadge from '@/components/LangBadge.vue';
import UiButton from '@/components/UiButton.vue';
import type { PracticeTask, TaskState } from '@/types';
import TaskFeedback from './TaskFeedback.vue';

const props = defineProps<{ task: PracticeTask<'question'>; state: TaskState }>();
const emit = defineEmits<{ check: [answer: string]; retry: [] }>();

const answer = ref((props.state.feedback?.answer as string | undefined) ?? '');
function retry() {
    answer.value = '';
    emit('retry');
}
</script>

<template>
    <section class="px-screen bg-panel py-[clamp(28px,4.4vw,58px)]">
        <div class="mx-auto flex max-w-[860px] flex-col items-start gap-4">
            <h1 class="text-xl font-semibold">Write a question about the marked words</h1>
            <p
                :lang="task.prompt.language"
                class="max-w-full font-display text-[clamp(26px,3.6vw,44px)] leading-[1.32] font-semibold [overflow-wrap:anywhere]"
            >
                {{ task.prompt.before
                }}<mark class="rounded-lg bg-blue box-decoration-clone px-2.5 text-white">{{ task.prompt.marked }}</mark
                >{{ task.prompt.after }}
            </p>
            <LangBadge :language="task.prompt.language" solid />
        </div>
    </section>
    <main class="px-screen flex-1 pt-[clamp(24px,3vw,40px)] pb-12">
        <form novalidate class="mx-auto flex max-w-[860px] flex-col gap-[18px]" @submit.prevent="!state.feedback && emit('check', answer)">
            <FormField v-slot="{ control }" id="answer" label="Your question" :error="state.error">
                <input
                    v-model="answer"
                    v-bind="control"
                    :lang="task.prompt.language"
                    autocomplete="off"
                    maxlength="300"
                    :readonly="!!state.feedback"
                    class="field min-h-[60px] rounded-xl border-2 border-ink px-[18px] text-xl font-semibold"
                />
            </FormField>
            <TaskFeedback v-if="state.feedback" :feedback="state.feedback" wrong-title="Not correct yet">
                <p :lang="task.prompt.language" class="mt-3 text-xl font-semibold">{{ state.feedback.corrected }}</p>
            </TaskFeedback>
            <slot name="problem" />
            <div class="flex flex-wrap gap-3">
                <template v-if="state.feedback">
                    <UiButton id="next-task" :href="state.nextHref" size="xl">{{ state.nextLabel }}</UiButton>
                    <UiButton variant="paper" size="xl" @click="retry">Try again</UiButton>
                </template>
                <UiButton v-else type="submit" size="xl" :busy="state.busy">{{ state.busy ? 'Checking…' : 'Check with AI' }}</UiButton>
            </div>
        </form>
    </main>
</template>
