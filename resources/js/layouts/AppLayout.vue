<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DemoAiLabel from '@/components/DemoAiLabel.vue';

defineProps<{ title: string; active: 'vocabulary' | 'notes' | 'practice' }>();

const items = [
    { key: 'vocabulary', label: 'Vocabulary', href: '/words' },
    { key: 'notes', label: 'Notes', href: '/notes' },
    { key: 'practice', label: 'Practice', href: '/practice' },
];
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen flex-col">
        <header
            class="px-screen flex min-h-[76px] flex-wrap items-center gap-x-7 gap-y-2 border-b border-line-soft bg-white py-3"
        >
            <Link href="/words" class="font-display text-lg font-semibold">Woordbank</Link>
            <nav aria-label="Main" class="flex flex-auto flex-wrap gap-1 max-sm:order-1 max-sm:w-full">
                <Link
                    v-for="item in items"
                    :key="item.key"
                    :href="item.href"
                    :aria-current="active === item.key ? 'page' : undefined"
                    class="flex min-h-[44px] items-center rounded-[10px] px-3.5 font-semibold"
                    :class="active === item.key ? 'bg-sun' : 'hover:bg-paper'"
                    >{{ item.label }}</Link
                >
            </nav>
            <div class="flex items-center gap-4 max-sm:ml-auto">
                <DemoAiLabel />
                <Link href="/logout" method="post" as="button" class="min-h-[44px] font-medium hover:text-blue">Log out</Link>
            </div>
        </header>
        <slot />
    </div>
</template>
