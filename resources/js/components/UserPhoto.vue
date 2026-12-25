<script setup lang="ts">
import { computed } from 'vue';

/** The photo, or the first letters of the name. The size comes from the class. */
const props = defineProps<{ name: string; photo: string | null }>();

const initials = computed(() => {
    const parts = props.name.trim().split(/\s+/);
    const letters = parts.length > 1 ? [parts[0], parts[parts.length - 1]] : parts;
    return letters.map((part) => Array.from(part)[0] ?? '').join('').toUpperCase();
});
</script>

<template>
    <img v-if="photo" :src="photo" alt="" class="rounded-full bg-paper object-cover" />
    <span v-else aria-hidden="true" class="flex items-center justify-center rounded-full bg-blue-soft font-semibold text-blue-ink">
        {{ initials }}
    </span>
</template>
