<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import UiButton from '@/components/UiButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Language, TaskType } from '@/types';

interface ResultWord {
    /** null when the word was removed after the round */
    id: number | null;
    language: Language;
    word: string;
    translation: string;
}
const props = defineProps<{
    round: { type: TaskType | null; language: Language | null };
    answers: boolean[];
    repeat: (ResultWord & { note: string })[];
    known: ResultWord[];
}>();

const score = computed(() => props.answers.filter(Boolean).length);
const numbers = ['No', 'One', 'Two', 'Three', 'Four', 'Five'];
const advice = computed(() => {
    const count = props.repeat.length;
    if (!count) return 'Great work. You know all the words in this round.';
    return count === 1
        ? 'One word needs more practice. It will come first in your next round.'
        : `${numbers[count]} words need more practice. They will come first in your next round.`;
});

const busy = ref(false);
const again = () => router.post('/practice', { ...props.round }, { onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
</script>

<template>
    <AppLayout title="Results" active="practice">
        <div class="flex flex-1 flex-wrap">
            <section class="px-screen flex min-w-0 flex-[1_1_340px] flex-col justify-center gap-[22px] bg-panel py-[clamp(28px,4vw,56px)]">
                <h1 class="font-display text-[clamp(30px,4vw,52px)] leading-[1.12] font-semibold">
                    {{ score }} of {{ answers.length }} correct
                </h1>
                <div
                    role="img"
                    :aria-label="`${score} correct, ${answers.length - score} to repeat`"
                    class="flex w-full max-w-[420px] gap-2"
                >
                    <span
                        v-for="(correct, index) in answers"
                        :key="index"
                        class="h-14 flex-1 rounded-[10px] shadow-[0_4px_0_var(--color-sun-shadow)]"
                        :class="correct ? 'bg-link' : 'bg-raised'"
                    />
                </div>
                <p class="max-w-[40ch] text-lg">{{ advice }}</p>
                <div class="flex flex-wrap gap-3">
                    <UiButton size="xl" :busy="busy" @click="again">Practise again</UiButton>
                    <UiButton href="/words" variant="white" size="xl">Back to vocabulary</UiButton>
                </div>
            </section>
            <main class="px-screen flex min-w-0 flex-[1.2_1_340px] flex-col justify-center gap-8 py-[clamp(28px,4vw,56px)]">
                <section v-if="repeat.length">
                    <h2 class="mb-1.5 text-2xl font-bold">Repeat these</h2>
                    <ul>
                        <li v-for="(item, index) in repeat" :key="index" class="border-b border-line py-3.5 [overflow-wrap:anywhere]">
                            <component
                                :is="item.id ? Link : 'span'"
                                :href="item.id ? `/words/${item.id}` : undefined"
                                :lang="item.language"
                                class="text-xl font-bold"
                                :class="item.id && 'hover:text-link'"
                                >{{ item.word }}</component
                            >
                            {{ ' ' }}<span lang="ru">{{ item.translation }}</span>
                            <div class="text-muted">{{ item.note }}</div>
                        </li>
                    </ul>
                </section>
                <section v-if="known.length">
                    <h2 class="mb-1.5 text-2xl font-bold">You know these</h2>
                    <ul>
                        <li v-for="(item, index) in known" :key="index" class="border-b border-line-soft py-2.5 [overflow-wrap:anywhere]">
                            <component
                                :is="item.id ? Link : 'span'"
                                :href="item.id ? `/words/${item.id}` : undefined"
                                :lang="item.language"
                                class="font-bold"
                                :class="item.id && 'hover:text-link'"
                                >{{ item.word }}</component
                            >
                            {{ ' ' }}<span lang="ru">{{ item.translation }}</span>
                        </li>
                    </ul>
                </section>
            </main>
        </div>
    </AppLayout>
</template>
