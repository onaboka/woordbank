<script setup lang="ts" generic="T extends string">
withDefaults(
    defineProps<{ label: string; options: { value: T; label: string }[]; tone?: 'paper' | 'sun' | 'blue' }>(),
    { tone: 'paper' },
);
const model = defineModel<T>({ required: true });

const tones = { paper: 'bg-paper', sun: 'bg-panel-deep', blue: 'bg-blue-deep' };
</script>

<template>
    <div role="group" :aria-label="label" class="flex gap-1 self-start rounded-xl p-1" :class="tones[tone]">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            :aria-pressed="model === option.value"
            class="min-h-[44px] rounded-[9px] px-4 font-semibold"
            :class="[
                model === option.value ? 'bg-raised text-ink' : tone === 'blue' ? 'text-white' : 'text-ink',
                tone === 'blue' && 'focus-visible:outline-sun',
            ]"
            @click="model = option.value"
        >
            {{ option.label }}
        </button>
    </div>
</template>
