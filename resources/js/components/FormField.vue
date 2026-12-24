<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ id: string; label: string; error?: string; hint?: string }>();

/** Bind this to the input: it links the label, the hint and the error. */
const control = computed(() => ({
    id: props.id,
    'aria-invalid': props.error ? ('true' as const) : undefined,
    'aria-describedby': props.error ? `${props.id}-error` : props.hint ? `${props.id}-hint` : undefined,
}));
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1.5">
        <div class="flex justify-between gap-3">
            <label :for="id" class="font-semibold">{{ label }}</label>
            <slot name="aside" />
        </div>
        <slot :control="control" />
        <span v-if="error" :id="`${id}-error`" role="alert" class="text-sm font-medium text-danger">{{ error }}</span>
        <span v-else-if="hint" :id="`${id}-hint`" class="text-sm text-muted">{{ hint }}</span>
    </div>
</template>
