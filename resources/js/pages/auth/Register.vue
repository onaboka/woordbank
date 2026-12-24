<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AuthTabs from '@/components/AuthTabs.vue';
import FormField from '@/components/FormField.vue';
import UiButton from '@/components/UiButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';

const form = useForm({ name: '', email: '', password: '' });
const submit = () => form.post('/register', { onFinish: () => form.reset('password') });
</script>

<template>
    <GuestLayout title="Register">
        <AuthTabs active="register" />
        <form novalidate class="flex flex-col gap-[18px]" @submit.prevent="submit">
            <h2 class="text-[28px] leading-[1.2] font-bold">Create your account</h2>
            <FormField v-slot="{ control }" id="reg-name" label="Name" :error="form.errors.name">
                <input v-model="form.name" v-bind="control" type="text" autocomplete="name" class="field" />
            </FormField>
            <FormField v-slot="{ control }" id="reg-email" label="Email" :error="form.errors.email">
                <input v-model="form.email" v-bind="control" type="email" autocomplete="email" placeholder="you@example.com" class="field" />
            </FormField>
            <FormField v-slot="{ control }" id="reg-pass" label="Password" hint="At least 8 characters" :error="form.errors.password">
                <input v-model="form.password" v-bind="control" type="password" autocomplete="new-password" class="field" />
            </FormField>
            <UiButton type="submit" :busy="form.processing">Create account</UiButton>
        </form>
    </GuestLayout>
</template>
