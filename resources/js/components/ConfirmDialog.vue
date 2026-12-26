<script setup lang="ts">
import { onMounted, useTemplateRef } from 'vue';
import UiButton from './UiButton.vue';

withDefaults(defineProps<{ title: string; text?: string; confirmLabel?: string; busy?: boolean }>(), {
    confirmLabel: 'Remove',
});
const emit = defineEmits<{ confirm: []; cancel: [] }>();

const dialog = useTemplateRef('dialog');
onMounted(() => dialog.value?.showModal());
</script>

<template>
    <dialog
        ref="dialog"
        aria-labelledby="confirm-title"
        class="m-auto w-[min(460px,calc(100vw-32px))] rounded-2xl bg-surface p-6 text-ink backdrop:bg-scrim"
        @close="emit('cancel')"
    >
        <h2 id="confirm-title" class="text-xl font-semibold [overflow-wrap:anywhere]">{{ title }}</h2>
        <p v-if="text" class="mt-1.5">{{ text }}</p>
        <div class="mt-5 flex justify-end gap-2.5">
            <UiButton variant="paper" size="sm" autofocus @click="dialog?.close()">Keep</UiButton>
            <UiButton variant="danger" size="sm" :busy="busy" @click="emit('confirm')">{{ confirmLabel }}</UiButton>
        </div>
    </dialog>
</template>
