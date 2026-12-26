<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import DemoAiLabel from '@/components/DemoAiLabel.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import UserPhoto from '@/components/UserPhoto.vue';
import type { SharedProps } from '@/types';

defineProps<{ title: string; active: 'vocabulary' | 'notes' | 'practice' | 'profile' }>();
const page = usePage<SharedProps>();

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
            class="px-screen flex min-h-[76px] flex-wrap items-center gap-x-7 gap-y-2 border-b border-line-soft bg-surface py-3"
        >
            <Link href="/words" class="font-display text-lg font-semibold">Woordbank</Link>
            <nav aria-label="Main" class="flex flex-auto flex-wrap gap-1 max-sm:order-1 max-sm:w-full">
                <Link
                    v-for="item in items"
                    :key="item.key"
                    :href="item.href"
                    :aria-current="active === item.key ? 'page' : undefined"
                    class="flex min-h-[44px] items-center rounded-[10px] px-3.5 font-semibold"
                    :class="active === item.key ? 'bg-sun text-on-sun' : 'hover:bg-paper'"
                    >{{ item.label }}</Link
                >
                <!-- On a phone the first row has no space for it. -->
                <ThemeToggle class="ml-auto sm:hidden" />
            </nav>
            <div class="flex items-center gap-4 max-sm:ml-auto max-sm:gap-3">
                <DemoAiLabel />
                <ThemeToggle class="max-sm:hidden" />
                <Link
                    v-if="page.props.user"
                    href="/profile"
                    aria-label="Your profile"
                    title="Your profile"
                    :aria-current="active === 'profile' ? 'page' : undefined"
                    class="rounded-full"
                    :class="active === 'profile' && 'ring-3 ring-sun'"
                >
                    <UserPhoto :name="page.props.user.name" :photo="page.props.user.photo" class="size-11" />
                </Link>
                <Link href="/logout" method="post" as="button" class="min-h-[44px] font-medium hover:text-link">Log out</Link>
            </div>
        </header>
        <slot />
    </div>
</template>
