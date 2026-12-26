<script setup lang="ts">
const icons = {
    plus: { box: 18, width: 2.4, path: 'M9 2v14M2 9h14' },
    close: { box: 18, width: 2.2, path: 'M4 4l10 10M14 4L4 14' },
    edit: { box: 20, width: 1.8, path: 'M3 17l1-4L13.5 3.5l3 3L7 16z' },
    trash: { box: 20, width: 1.8, path: 'M3 5h14M8 5V3h4v2M5 5l1 12h8l1-12M8.5 8.5v5M11.5 8.5v5' },
    sun: {
        box: 20,
        width: 1.8,
        path: 'M10 6.5a3.5 3.5 0 1 0 0 7a3.5 3.5 0 0 0 0-7M10 1.5v2M10 16.5v2M1.5 10h2M16.5 10h2M4 4l1.4 1.4M14.6 14.6L16 16M4 16l1.4-1.4M14.6 5.4L16 4',
    },
    moon: { box: 20, width: 1.8, path: 'M16.5 12A7 7 0 0 1 8 3.5a7 7 0 1 0 8.5 8.5z' },
    speaker: {
        box: 20,
        width: 1.8,
        path: 'M3 8v4h3l4 3.5v-11L6 8zM13 7.5c1.3 1.3 1.3 3.7 0 5M15.5 5c2.7 2.7 2.7 7.3 0 10',
    },
};
const props = defineProps<{ name: keyof typeof icons }>();
const icon = icons[props.name];
</script>

<template>
    <svg
        aria-hidden="true"
        class="flex-none"
        :width="icon.box"
        :height="icon.box"
        :viewBox="`0 0 ${icon.box} ${icon.box}`"
        fill="none"
        stroke="currentColor"
        :stroke-width="icon.width"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path :d="icon.path" />
    </svg>
</template>
