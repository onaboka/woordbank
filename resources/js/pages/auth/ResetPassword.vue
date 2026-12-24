<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import UiButton from '@/components/UiButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

const props = defineProps<{ token: string; email: string }>();
const form = useForm({ token: props.token, email: props.email, password: '' });
</script>

<template>
    <GuestLayout title="New password">
        <form novalidate class="flex flex-col gap-[18px]" @submit.prevent="form.post('/reset-password')">
            <h2 class="text-[28px] leading-[1.2] font-bold">Choose a new password</h2>
            <FormField v-slot="{ control }" id="reset-email" label="Email" :error="form.errors.email">
                <input v-model="form.email" v-bind="control" type="email" autocomplete="email" class="field" />
            </FormField>
            <FormField v-slot="{ control }" id="reset-pass" label="New password" hint="At least 8 characters" :error="form.errors.password">
                <input v-model="form.password" v-bind="control" type="password" autocomplete="new-password" class="field" />
            </FormField>
            <UiButton type="submit" :busy="form.processing">Save password</UiButton>
        </form>
    </GuestLayout>
</template>
