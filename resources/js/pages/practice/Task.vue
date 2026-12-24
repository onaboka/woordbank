<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import ArticleTask from '@/components/practice/ArticleTask.vue';
import BuildTask from '@/components/practice/BuildTask.vue';
import GapTask from '@/components/practice/GapTask.vue';
import QuestionTask from '@/components/practice/QuestionTask.vue';
import TaskBar from '@/components/practice/TaskBar.vue';
import TranslateTask from '@/components/practice/TranslateTask.vue';
import type { PracticeTask, TaskState } from '@/types';

const props = defineProps<{ round: { id: number; total: number }; task: PracticeTask }>();

const url = computed(() => `/practice/${props.round.id}/tasks/${props.task.position}`);
const isLast = computed(() => props.task.position === props.round.total);

const busy = ref(false);
const retrying = ref(false);
const errors = ref<Record<string, string>>({});

const state = computed<TaskState>(() => ({
    feedback: retrying.value ? null : props.task.feedback,
    busy: busy.value,
    error: errors.value.answer,
    nextHref: isLast.value ? `/practice/${props.round.id}/results` : `/practice/${props.round.id}/tasks/${props.task.position + 1}`,
    nextLabel: isLast.value ? 'See results' : 'Next task',
}));

function send(data: { answer?: string | string[]; show?: boolean }) {
    if (busy.value) return;
    router.post(url.value, data, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            busy.value = true;
            errors.value = {};
        },
        onSuccess: async () => {
            retrying.value = false;
            await nextTick();
            document.getElementById('next-task')?.focus();
        },
        onError: (result) => (errors.value = result as Record<string, string>),
        onFinish: () => (busy.value = false),
    });
}

async function retry() {
    retrying.value = true;
    await nextTick();
    document.querySelector<HTMLElement>('#answer, #word-pool button')?.focus();
}
</script>

<template>
    <Head title="Practice" />
    <div class="flex min-h-screen flex-col">
        <TaskBar :step="task.position" :total="round.total" />
        <TranslateTask
            v-if="task.type === 'translate'"
            :task="task"
            :state="state"
            @check="send({ answer: $event })"
            @show="send({ show: true })"
            @retry="retry"
        >
            <template #problem>
                <p v-if="errors.ai" role="alert" class="rounded-[14px] bg-danger-soft px-[22px] py-4">
                    {{ errors.ai }} This does not count as a mistake.
                </p>
            </template>
        </TranslateTask>
        <BuildTask v-else-if="task.type === 'build'" :task="task" :state="state" @check="send({ answer: $event })" @retry="retry">
            <template #problem>
                <p v-if="errors.ai" role="alert" class="rounded-[14px] bg-danger-soft px-[22px] py-4">
                    {{ errors.ai }} This does not count as a mistake.
                </p>
            </template>
        </BuildTask>
        <QuestionTask v-else-if="task.type === 'question'" :task="task" :state="state" @check="send({ answer: $event })" @retry="retry">
            <template #problem>
                <p v-if="errors.ai" role="alert" class="rounded-[14px] bg-danger-soft px-[22px] py-4">
                    {{ errors.ai }} This does not count as a mistake.
                </p>
            </template>
        </QuestionTask>
        <GapTask v-else-if="task.type === 'gap'" :task="task" :state="state" @check="send({ answer: $event })" />
        <ArticleTask v-else :task="task" :state="state" @check="send({ answer: $event })" />
    </div>
</template>
