<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, useTemplateRef } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import ExportWords from '@/components/ExportWords.vue';
import FormField from '@/components/FormField.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import UserPhoto from '@/components/UserPhoto.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { preparePhoto } from '@/lib/photo';
import type { Language, SharedProps } from '@/types';

const props = defineProps<{
    profile: { name: string; email: string; birth_date: string | null; native_language: string | null };
    languages: { value: string; label: string }[];
    wordCounts: Record<Language, number>;
    today: string;
}>();

const page = usePage<SharedProps>();
const photo = computed(() => page.props.user?.photo ?? null);

const form = useForm({
    name: props.profile.name,
    email: props.profile.email,
    birth_date: props.profile.birth_date ?? '',
    native_language: props.profile.native_language ?? '',
    current_password: '',
});
const emailChanged = computed(() => form.email.trim().toLowerCase() !== props.profile.email);

const save = () =>
    form.put('/profile', {
        preserveScroll: true,
        onSuccess: () => {
            form.email = props.profile.email;
            form.reset('current_password');
        },
        onError: () => form.reset('current_password'),
    });

const picker = useTemplateRef('picker');
const photoBusy = ref(false);
const photoError = ref('');
const removing = ref(false);

async function choosePhoto() {
    const file = picker.value?.files?.[0];
    if (!file) return;
    photoError.value = '';
    photoBusy.value = true;
    try {
        const prepared = await preparePhoto(file);
        router.post(
            '/profile/photo',
            { photo: prepared },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => (photoError.value = errors.photo ?? 'The photo was not saved. Try again.'),
                onFinish: () => (photoBusy.value = false),
            },
        );
    } catch {
        photoError.value = 'This file cannot be opened. Choose a JPG, PNG or WebP photo.';
        photoBusy.value = false;
    }
    // The same file can be chosen again.
    if (picker.value) picker.value.value = '';
}

const removePhoto = () =>
    router.delete('/profile/photo', { preserveScroll: true, preserveState: true, onFinish: () => (removing.value = false) });
</script>

<template>
    <AppLayout title="Your profile" active="profile">
        <section class="px-screen bg-panel py-[clamp(24px,3.4vw,44px)]">
            <div class="mx-auto flex max-w-[760px] flex-wrap items-center gap-6">
                <UserPhoto :name="page.props.user?.name ?? ''" :photo="photo" class="size-28 flex-none text-4xl" />
                <div class="flex min-w-0 flex-[1_1_260px] flex-col gap-3">
                    <h1 class="font-display text-[clamp(28px,3.4vw,44px)] leading-[1.1] font-semibold">Your profile</h1>
                    <div class="flex flex-wrap gap-2.5">
                        <UiButton variant="white" size="sm" :busy="photoBusy" @click="picker?.click()">
                            {{ photo ? 'Change photo' : 'Add photo' }}
                        </UiButton>
                        <UiButton v-if="photo" variant="danger-outline" size="sm" @click="removing = true">Remove photo</UiButton>
                    </div>
                    <input
                        ref="picker"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        aria-label="Photo"
                        class="hidden"
                        @change="choosePhoto"
                    />
                    <p v-if="photoError" role="alert" class="rounded-[10px] bg-danger-soft px-4 py-2.5 font-medium text-danger">
                        {{ photoError }}
                    </p>
                </div>
            </div>
        </section>
        <main class="px-screen mx-auto flex w-full max-w-[872px] flex-col gap-6 pt-7 pb-16">
            <StatusMessage class="empty:hidden" />
            <form novalidate class="flex flex-col gap-[18px]" @submit.prevent="save">
                <FormField v-slot="{ control }" id="profile-name" label="Full name" :error="form.errors.name">
                    <input v-model="form.name" v-bind="control" type="text" autocomplete="name" maxlength="100" class="field" />
                </FormField>
                <FormField v-slot="{ control }" id="profile-email" label="Email" :error="form.errors.email">
                    <input v-model="form.email" v-bind="control" type="email" autocomplete="email" class="field" />
                </FormField>
                <FormField
                    v-if="emailChanged"
                    v-slot="{ control }"
                    id="profile-password"
                    label="Your password"
                    hint="We ask for it because you log in with your email."
                    :error="form.errors.current_password"
                >
                    <input v-model="form.current_password" v-bind="control" type="password" autocomplete="current-password" class="field" />
                </FormField>
                <div class="flex flex-wrap gap-[18px]">
                    <FormField
                        v-slot="{ control }"
                        id="profile-birth"
                        label="Date of birth"
                        class="flex-[1_1_240px]"
                        :error="form.errors.birth_date"
                    >
                        <input
                            v-model="form.birth_date"
                            v-bind="control"
                            type="date"
                            autocomplete="bday"
                            min="1900-01-02"
                            :max="today"
                            class="field"
                        />
                    </FormField>
                    <FormField
                        v-slot="{ control }"
                        id="profile-language"
                        label="Your own language"
                        class="flex-[1_1_240px]"
                        :error="form.errors.native_language"
                    >
                        <select v-model="form.native_language" v-bind="control" class="field">
                            <option value="">Not chosen</option>
                            <option v-for="language in languages" :key="language.value" :value="language.value">{{ language.label }}</option>
                        </select>
                    </FormField>
                </div>
                <div><UiButton type="submit" :busy="form.processing">Save changes</UiButton></div>
            </form>
            <ExportWords :counts="wordCounts" class="mt-4" />
        </main>
        <ConfirmDialog v-if="removing" title="Remove your photo?" @confirm="removePhoto" @cancel="removing = false" />
    </AppLayout>
</template>
