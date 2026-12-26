<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FormField from '@/components/FormField.vue';
import NewTag from '@/components/NewTag.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Tag } from '@/types';

type CountedTag = Tag & { words_count: number };
defineProps<{ tags: CountedTag[] }>();

const editing = ref<number | null>(null);
const form = useForm({ name: '' });

function edit(tag: Tag) {
    editing.value = tag.id;
    form.name = tag.name;
    form.clearErrors();
}
const rename = () => form.put(`/tags/${editing.value}`, { preserveScroll: true, onSuccess: () => (editing.value = null) });

const toRemove = ref<CountedTag | null>(null);
const remove = () => router.delete(`/tags/${toRemove.value!.id}`, { preserveScroll: true, onFinish: () => (toRemove.value = null) });
</script>

<template>
    <AppLayout title="Tags" active="vocabulary">
        <section class="px-screen bg-panel py-[clamp(24px,3.4vw,44px)]">
            <div class="mx-auto max-w-[760px]">
                <Link href="/words" class="flex min-h-[44px] w-fit items-center font-semibold underline hover:text-link">Back to vocabulary</Link>
                <h1 class="mt-2 font-display text-[clamp(28px,3.4vw,44px)] leading-[1.1] font-semibold">Tags</h1>
            </div>
        </section>
        <main class="px-screen mx-auto flex w-full max-w-[872px] flex-col gap-6 pt-7 pb-16">
            <StatusMessage class="empty:hidden" />
            <NewTag />
            <p v-if="!tags.length" class="rounded-xl bg-paper p-5">You have no tags. Add one to group your words.</p>
            <ul v-else>
                <li v-for="tag in tags" :key="tag.id" class="border-b border-line-soft py-2">
                    <form v-if="editing === tag.id" novalidate class="flex flex-wrap items-end gap-2.5" @submit.prevent="rename">
                        <FormField v-slot="{ control }" id="tag-name" label="Name" class="flex-[1_1_220px]" :error="form.errors.name">
                            <input v-model="form.name" v-bind="control" maxlength="40" class="field" @keydown.esc="editing = null" />
                        </FormField>
                        <UiButton type="submit" :busy="form.processing">Save</UiButton>
                        <UiButton variant="paper" @click="editing = null">Cancel</UiButton>
                    </form>
                    <div v-else class="flex min-h-[50px] items-center gap-2">
                        <span class="min-w-0 flex-1 text-lg font-semibold [overflow-wrap:anywhere]"
                            >{{ tag.name }}
                            <span class="ml-1.5 text-sm font-normal text-muted"
                                >{{ tag.words_count }} {{ tag.words_count === 1 ? 'word' : 'words' }}</span
                            ></span
                        >
                        <button
                            type="button"
                            :aria-label="`Rename ${tag.name}`"
                            class="flex size-11 items-center justify-center rounded-[10px] hover:bg-paper"
                            @click="edit(tag)"
                        >
                            <AppIcon name="edit" />
                        </button>
                        <button
                            type="button"
                            :aria-label="`Remove ${tag.name}`"
                            class="flex size-11 items-center justify-center rounded-[10px] text-danger hover:bg-danger-soft"
                            @click="toRemove = tag"
                        >
                            <AppIcon name="trash" />
                        </button>
                    </div>
                </li>
            </ul>
        </main>
        <ConfirmDialog
            v-if="toRemove"
            :title="`Remove the tag “${toRemove.name}”?`"
            text="Your words stay in the vocabulary."
            @confirm="remove"
            @cancel="toRemove = null"
        />
    </AppLayout>
</template>
