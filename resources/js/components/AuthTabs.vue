<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ active: 'login' | 'register' }>();
const tabs = [
    { key: 'login', label: 'Log in', href: '/login' },
    { key: 'register', label: 'Register', href: '/register' },
];
</script>

<template>
    <nav aria-label="Account" class="grid grid-cols-2 gap-1 rounded-xl bg-paper p-1">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            :aria-current="active === tab.key ? 'page' : undefined"
            class="flex min-h-[44px] items-center justify-center rounded-[9px] font-semibold"
            :class="active === tab.key && 'bg-raised'"
            >{{ tab.label }}</Link
        >
    </nav>
</template>
