<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import UiButton from '@/components/UiButton.vue';
import type { PracticeTask, TaskState } from '@/types';
import TaskFeedback from './TaskFeedback.vue';

const props = defineProps<{ task: PracticeTask<'build'>; state: TaskState }>();
const emit = defineEmits<{ check: [answer: string[]]; retry: [] }>();

const tokens = props.task.prompt.tokens;

/** Positions in "tokens", because a sentence can have the same word two times. */
const order = ref<number[]>([]);
for (const word of (props.state.feedback?.answer as string[] | undefined) ?? []) {
    order.value.push(tokens.findIndex((token, index) => token === word && !order.value.includes(index)));
}

const pool = computed(() => tokens.map((text, index) => ({ text, index })).filter((token) => !order.value.includes(token.index)));
const left = computed(() => pool.value.length);

async function place(index: number, event: MouseEvent) {
    order.value.push(index);
    // With the keyboard, keep the focus near the words.
    if (event.detail === 0) {
        await nextTick();
        document.querySelector<HTMLElement>('#word-pool button, #check-sentence')?.focus();
    }
}
async function takeBack(index: number, event: MouseEvent) {
    order.value = order.value.filter((item) => item !== index);
    if (event.detail === 0) {
        await nextTick();
        document.querySelector<HTMLElement>('#placed button, #word-pool button')?.focus();
    }
}
function clear() {
    order.value = [];
    if (props.state.feedback) emit('retry');
}
</script>

<template>
    <section class="px-screen bg-panel py-[clamp(24px,3.6vw,48px)]">
        <div class="mx-auto flex max-w-[860px] flex-col gap-6">
            <div>
                <h1 class="text-xl font-semibold">Put the words in the right order</h1>
                <p v-if="task.prompt.translation" lang="ru" class="mt-1 text-[clamp(22px,2.6vw,30px)] leading-[1.3] font-semibold">
                    {{ task.prompt.translation }}
                </p>
            </div>
            <div
                id="placed"
                role="group"
                aria-label="Your sentence"
                class="flex min-h-[156px] flex-wrap content-start gap-3 rounded-2xl bg-panel-deep p-[18px]"
            >
                <button
                    v-for="index in order"
                    :key="index"
                    type="button"
                    :lang="task.prompt.language"
                    :disabled="!!state.feedback || state.busy"
                    class="min-h-[54px] rounded-[10px] bg-raised px-[18px] text-[22px] font-semibold shadow-[0_4px_0_var(--color-tray-shadow)]"
                    @click="takeBack(index, $event)"
                >
                    {{ tokens[index] }}
                </button>
                <span v-if="!order.length" class="self-center text-lg">Tap the words below</span>
            </div>
        </div>
    </section>
    <main class="px-screen flex-1 pt-[clamp(24px,3vw,36px)] pb-12">
        <div class="mx-auto flex max-w-[860px] flex-col gap-[22px]">
            <template v-if="!state.feedback">
                <div id="word-pool" role="group" aria-label="Words to use" class="flex min-h-[58px] flex-wrap gap-3">
                    <button
                        v-for="token in pool"
                        :key="token.index"
                        type="button"
                        :lang="task.prompt.language"
                        class="min-h-[54px] rounded-[10px] border-[1.5px] border-field bg-surface px-[18px] text-[22px] font-semibold hover:bg-paper"
                        @click="place(token.index, $event)"
                    >
                        {{ token.text }}
                    </button>
                </div>
                <slot name="problem" />
                <p v-if="state.error" role="alert" class="font-medium text-danger">{{ state.error }}</p>
                <div class="flex flex-wrap items-center gap-3">
                    <UiButton
                        id="check-sentence"
                        size="xl"
                        :disabled="left > 0"
                        :busy="state.busy"
                        @click="emit('check', order.map((index) => tokens[index]))"
                        >{{ state.busy ? 'Checking…' : 'Check with AI' }}</UiButton
                    >
                    <UiButton variant="paper" size="xl" :busy="state.busy" @click="clear">Start again</UiButton>
                    <span role="status" class="text-muted">{{
                        left ? `${left} ${left === 1 ? 'word' : 'words'} left` : 'All words used'
                    }}</span>
                </div>
            </template>
            <template v-else>
                <TaskFeedback :feedback="state.feedback" wrong-title="Not correct yet">
                    <p class="mt-2.5">
                        <strong :lang="task.prompt.language">{{ state.feedback.corrected }}</strong>
                    </p>
                </TaskFeedback>
                <div class="flex flex-wrap gap-3">
                    <UiButton id="next-task" :href="state.nextHref" size="xl">{{ state.nextLabel }}</UiButton>
                    <UiButton variant="paper" size="xl" @click="clear">Try again</UiButton>
                </div>
            </template>
        </div>
    </main>
</template>
