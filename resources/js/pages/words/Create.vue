<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import LangBadge from '@/components/LangBadge.vue';
import UiButton from '@/components/UiButton.vue';
import WordFields from '@/components/WordFields.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Tag, WordFormData } from '@/types';

defineProps<{ tags: Tag[] }>();

const form = useForm<WordFormData>({
    language: 'nl',
    word: '',
    translation: '',
    description: '',
    article: '',
    plural: '',
    sentences: [{ text: '', translation: '' }],
    tags: [],
});
</script>

<template>
    <AppLayout title="Add a word" active="vocabulary">
        <div class="flex flex-1 flex-wrap">
            <main class="px-screen flex min-w-0 flex-[1.3_1_340px] flex-col gap-5 pt-[clamp(24px,3vw,40px)] pb-12">
                <h1 class="font-display text-[clamp(28px,3vw,38px)] leading-[1.12] font-semibold">Add a word</h1>
                <form novalidate class="flex flex-col gap-5" @submit.prevent="form.post('/words')">
                    <WordFields :form="form" :tags="tags" word-label="New word" />
                    <div class="mt-1.5 flex flex-wrap gap-3">
                        <UiButton type="submit" :busy="form.processing">Save to vocabulary</UiButton>
                        <UiButton href="/words" variant="paper">Cancel</UiButton>
                    </div>
                </form>
            </main>
            <aside
                aria-label="Preview"
                class="px-screen flex min-w-0 flex-[1_1_340px] flex-col justify-center gap-[18px] bg-panel py-[clamp(24px,4vw,56px)]"
            >
                <p class="font-semibold">Your card</p>
                <div
                    class="flex flex-col items-start gap-3.5 rounded-2xl bg-surface p-[clamp(22px,3vw,36px)] shadow-[0_6px_0_var(--color-sun-shadow)] [overflow-wrap:anywhere]"
                >
                    <LangBadge :language="form.language" />
                    <div :lang="form.language" class="font-display text-[clamp(28px,3.4vw,42px)] leading-[1.12] font-semibold">
                        {{ form.word || 'New word' }}
                    </div>
                    <div lang="ru" class="text-[22px] font-semibold">{{ form.translation || 'перевод' }}</div>
                    <div v-if="form.description">{{ form.description }}</div>
                    <div v-if="form.sentences[0]?.text" :lang="form.language" class="self-stretch border-t border-line-soft pt-3.5 text-lg">
                        {{ form.sentences[0].text }}
                    </div>
                </div>
                <p>
                    Have many words at once?
                    <Link href="/notes" class="font-semibold underline hover:text-link">Pick them from your notes</Link>
                </p>
            </aside>
        </div>
    </AppLayout>
</template>
