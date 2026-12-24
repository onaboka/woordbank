<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormField from './FormField.vue';
import UiButton from './UiButton.vue';

const emit = defineEmits<{ created: [name: string] }>();
const form = useForm({ name: '' });

function add() {
    const name = form.name.trim();
    form.post('/tags', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('created', name);
        },
    });
}
</script>

<!-- Not a <form>, because it is also used inside the word form. -->
<template>
    <FormField v-slot="{ control }" id="new-tag" label="New tag" :error="form.errors.name">
        <div class="flex gap-2.5">
            <input v-model="form.name" v-bind="control" maxlength="40" class="field min-w-0 flex-1" @keydown.enter.prevent="add" />
            <UiButton variant="paper" :busy="form.processing" @click="add">Add tag</UiButton>
        </div>
    </FormField>
</template>
