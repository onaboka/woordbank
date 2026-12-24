<script setup lang="ts">
import { computed } from 'vue';
import type { Feedback } from '@/types';

const props = withDefaults(defineProps<{ feedback: Feedback; wrongTitle?: string }>(), { wrongTitle: 'Not correct' });

const look = computed(() => {
    if (props.feedback.answer === null) return { title: 'Here is the answer', box: 'bg-paper', ink: '' };
    return {
        correct: { title: 'Correct', box: 'bg-correct-soft', ink: 'text-correct' },
        almost: { title: 'Almost correct', box: 'bg-almost-soft', ink: 'text-almost' },
        wrong: { title: props.wrongTitle, box: 'bg-wrong-soft', ink: 'text-wrong' },
    }[props.feedback.verdict];
});
</script>

<template>
    <div role="status" class="rounded-[14px] px-[22px] py-5 [overflow-wrap:anywhere]" :class="look.box">
        <strong class="block text-xl" :class="look.ink">{{ look.title }}</strong>
        <p class="mt-1.5">{{ feedback.explanation }}</p>
        <slot />
    </div>
</template>
