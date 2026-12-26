<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

const form = useForm({ email: '' });
</script>

<template>
    <GuestLayout title="Forgot password">
        <StatusMessage />
        <form novalidate class="flex flex-col gap-[18px]" @submit.prevent="form.post('/forgot-password')">
            <h2 class="text-[28px] leading-[1.2] font-bold">Forgot your password?</h2>
            <p>Write your email. We send you a link to choose a new password.</p>
            <FormField v-slot="{ control }" id="forgot-email" label="Email" :error="form.errors.email">
                <input v-model="form.email" v-bind="control" type="email" autocomplete="email" placeholder="you@example.com" class="field" />
            </FormField>
            <UiButton type="submit" :busy="form.processing">Send link</UiButton>
            <Link href="/login" class="self-start text-link underline hover:text-ink">Back to log in</Link>
        </form>
    </GuestLayout>
</template>
