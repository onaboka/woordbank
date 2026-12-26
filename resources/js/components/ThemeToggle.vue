<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import { theme, toggleTheme } from '@/lib/theme';
</script>

<template>
    <button
        type="button"
        aria-label="Dark theme"
        :aria-pressed="theme === 'dark'"
        :title="theme === 'dark' ? 'Use the light theme' : 'Use the dark theme'"
        class="flex size-11 flex-none items-center justify-center rounded-[10px] hover:text-link"
        @click="toggleTheme"
    >
        <AppIcon :name="theme === 'dark' ? 'sun' : 'moon'" :key="theme" />
    </button>
</template>
