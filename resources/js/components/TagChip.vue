<script setup lang="ts">
defineProps<{ on: boolean }>();
</script>

<template>
    <button
        type="button"
        :aria-pressed="on"
        class="min-h-[44px] rounded-[22px] border-[1.5px] px-4 font-medium [overflow-wrap:anywhere]"
        :class="on ? 'border-ink bg-ink text-on-ink' : 'border-field bg-surface hover:bg-paper'"
    >
        <slot />
    </button>
</template>
