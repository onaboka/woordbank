<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/components/AppIcon.vue';
import DemoAiLabel from '@/components/DemoAiLabel.vue';

defineProps<{ step: number; total: number }>();
</script>

<template>
    <header class="px-screen flex min-h-[76px] items-center gap-[clamp(12px,2vw,28px)] bg-surface py-3">
        <Link
            href="/practice"
            aria-label="Close practice"
            class="flex size-11 flex-none items-center justify-center rounded-[10px] bg-paper hover:bg-line-soft"
            ><AppIcon name="close"
        /></Link>
        <div aria-hidden="true" class="flex min-w-0 flex-1 gap-1.5">
            <span v-for="part in total" :key="part" class="h-3 flex-1 rounded-md" :class="part <= step ? 'bg-link' : 'bg-off'" />
        </div>
        <span class="flex-none font-semibold">{{ step }} of {{ total }}</span>
        <DemoAiLabel />
    </header>
</template>
