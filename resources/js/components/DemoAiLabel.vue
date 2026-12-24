<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
</script>

<template>
    <span
        v-if="page.props.demoAi"
        title="Answers come from a simple demo, not from a real AI"
        class="flex-none rounded-md bg-paper px-2 py-0.5 text-[13px] font-medium text-muted"
        >Demo AI</span
    >
</template>
