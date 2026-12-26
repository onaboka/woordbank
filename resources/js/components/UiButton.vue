<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        href?: string;
        variant?: 'primary' | 'paper' | 'white' | 'sun' | 'soft' | 'outline' | 'danger' | 'danger-outline';
        size?: 'sm' | 'md' | 'lg' | 'xl';
        type?: 'button' | 'submit';
        disabled?: boolean;
        busy?: boolean;
    }>(),
    { variant: 'primary', size: 'lg', type: 'button' },
);

const variants = {
    primary: 'bg-blue text-white hover:bg-blue-deep',
    paper: 'bg-paper text-ink hover:bg-line-soft',
    white: 'bg-raised text-ink hover:bg-paper',
    sun: 'bg-sun text-on-sun hover:bg-sun-deep',
    soft: 'bg-blue-soft text-blue-ink hover:bg-blue-soft-deep',
    outline: 'border-[1.5px] border-ink bg-surface text-ink hover:bg-paper',
    danger: 'bg-danger text-on-ink hover:bg-wrong',
    'danger-outline': 'border-[1.5px] border-danger bg-surface text-danger hover:bg-danger-soft',
};
const sizes = {
    sm: 'min-h-[44px] px-4',
    md: 'min-h-[48px] px-5',
    lg: 'min-h-[52px] px-[22px]',
    xl: 'min-h-[54px] px-7',
};

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2.5 rounded-[10px] text-center font-semibold no-underline',
    sizes[props.size],
    props.disabled ? 'cursor-not-allowed bg-off text-muted' : variants[props.variant],
    props.busy && 'opacity-70',
]);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes"><slot /></Link>
    <button v-else :type="type" :disabled="disabled || busy" :aria-busy="busy || undefined" :class="classes"><slot /></button>
</template>
