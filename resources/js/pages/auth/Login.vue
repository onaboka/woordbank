<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthTabs from '@/components/AuthTabs.vue';
import FormField from '@/components/FormField.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

const form = useForm({ email: '', password: '' });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <GuestLayout title="Log in">
        <AuthTabs active="login" />
        <StatusMessage />
        <form novalidate class="flex flex-col gap-[18px]" @submit.prevent="submit">
            <h2 class="text-[28px] leading-[1.2] font-bold">Welcome back</h2>
            <FormField v-slot="{ control }" id="login-email" label="Email" :error="form.errors.email">
                <input v-model="form.email" v-bind="control" type="email" autocomplete="email" placeholder="you@example.com" class="field" />
            </FormField>
            <FormField id="login-pass" label="Password" :error="form.errors.password">
                <template #aside><Link href="/forgot-password" class="text-link underline hover:text-ink">Forgot password?</Link></template>
                <template #default="{ control }">
                    <input v-model="form.password" v-bind="control" type="password" autocomplete="current-password" class="field" />
                </template>
            </FormField>
            <UiButton type="submit" :busy="form.processing">Log in</UiButton>
        </form>
    </GuestLayout>
</template>
