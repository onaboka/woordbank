<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import LangBadge from '@/components/LangBadge.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import WordFields from '@/components/WordFields.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { markWords } from '@/lib/highlight';
import { noteQuery } from '@/lib/noteSearch';
import { canSpeak, speak } from '@/lib/speech';
import type { Tag, Word, WordFormData } from '@/types';

const props = defineProps<{ word: Word; tags: Tag[] }>();

const formData = (): WordFormData => ({
    language: props.word.language,
    word: props.word.word,
    translation: props.word.translation,
    description: props.word.description ?? '',
    article: props.word.article ?? '',
    plural: props.word.plural ?? '',
    sentences: props.word.sentences.length
        ? props.word.sentences.map(({ text, translation }) => ({ text, translation: translation ?? '' }))
        : [{ text: '', translation: '' }],
    tags: props.word.tags.map((tag) => tag.id),
});

const form = useForm<WordFormData>(formData());
const editing = ref(new URLSearchParams(window.location.search).has('edit'));
const confirming = ref(false);
const removing = ref(false);

async function edit() {
    Object.assign(form, formData());
    form.clearErrors();
    confirming.value = false;
    editing.value = true;
    await nextTick();
    document.getElementById('w-word')?.focus();
}

const save = () => form.put(`/words/${props.word.id}`, { onSuccess: () => (editing.value = false) });

const starting = ref(false);
const practise = () =>
    router.post(
        '/practice',
        { word: props.word.id },
        { onStart: () => (starting.value = true), onFinish: () => (starting.value = false) },
    );

async function cancel() {
    editing.value = false;
    await nextTick();
    document.getElementById('edit-word')?.focus();
}

function findInNotes() {
    noteQuery.value = props.word.word;
    router.visit('/notes', { onSuccess: () => document.getElementById('note-search')?.focus() });
}

async function askRemove() {
    confirming.value = true;
    await nextTick();
    document.getElementById('keep-word')?.focus();
}

const remove = () =>
    router.delete(`/words/${props.word.id}`, { onStart: () => (removing.value = true), onFinish: () => (removing.value = false) });
</script>

<template>
    <AppLayout :title="word.word" active="vocabulary">
        <div class="flex flex-1 flex-wrap">
            <section
                class="px-screen flex min-w-0 flex-[1_1_340px] flex-col justify-between gap-9 bg-panel pt-[clamp(20px,3vw,40px)] pb-[clamp(28px,4vw,56px)]"
            >
                <Link href="/words" class="flex min-h-[44px] items-center self-start font-semibold underline hover:text-link">
                    Back to vocabulary
                </Link>
                <div class="flex flex-col items-start gap-4">
                    <LangBadge :language="word.language" solid />
                    <h1
                        :lang="word.language"
                        class="font-display text-[clamp(32px,4.4vw,58px)] leading-[1.08] font-semibold [overflow-wrap:anywhere]"
                    >
                        {{ word.word }}
                    </h1>
                    <p v-if="word.article || word.plural" class="text-lg [overflow-wrap:anywhere]">
                        <template v-if="word.article">{{ word.article }} {{ word.word }}<template v-if="word.plural">, </template></template>
                        <template v-if="word.plural">plural: {{ word.plural }}</template>
                    </p>
                    <UiButton v-if="canSpeak" variant="white" size="md" @click="speak(word.word, word.language)">
                        <AppIcon name="speaker" />Listen
                    </UiButton>
                </div>
                <p>Added {{ word.added }}</p>
            </section>

            <main class="px-screen flex min-w-0 flex-[1.3_1_340px] flex-col gap-7 pt-[clamp(20px,3vw,40px)] pb-[clamp(28px,4vw,56px)]">
                <div v-if="!editing" class="flex flex-col gap-7">
                    <div class="flex flex-wrap justify-end gap-2.5">
                        <UiButton id="edit-word" variant="outline" size="sm" @click="edit">Edit</UiButton>
                        <UiButton variant="danger-outline" size="sm" @click="askRemove">Remove</UiButton>
                    </div>
                    <StatusMessage />
                    <div
                        v-if="confirming"
                        role="alert"
                        class="flex flex-wrap items-center justify-between gap-3.5 rounded-xl bg-danger-soft px-5 py-[18px]"
                    >
                        <span class="flex-[1_1_220px] [overflow-wrap:anywhere]">
                            <strong>Remove “{{ word.word }}”?</strong> Its sentences are removed too.
                        </span>
                        <span class="flex gap-2.5">
                            <UiButton id="keep-word" variant="white" size="sm" @click="confirming = false">Keep</UiButton>
                            <UiButton variant="danger" size="sm" :busy="removing" @click="remove">Remove</UiButton>
                        </span>
                    </div>
                    <section>
                        <h2 class="mb-1 font-semibold text-muted">Russian translation</h2>
                        <p lang="ru" class="text-[clamp(24px,2.6vw,32px)] leading-tight font-semibold [overflow-wrap:anywhere]">
                            {{ word.translation }}
                        </p>
                    </section>
                    <section v-if="word.description">
                        <h2 class="mb-1 font-semibold text-muted">Description in English</h2>
                        <p class="max-w-[60ch] text-lg [overflow-wrap:anywhere]">{{ word.description }}</p>
                    </section>
                    <section>
                        <h2 class="mb-2.5 font-semibold text-muted">My sentences</h2>
                        <ul v-if="word.sentences.length" class="flex flex-col gap-2.5">
                            <li
                                v-for="sentence in word.sentences"
                                :key="sentence.id"
                                class="rounded-xl bg-paper px-[18px] py-3.5 [overflow-wrap:anywhere]"
                            >
                                <span :lang="word.language" class="block text-lg font-medium"
                                    ><component
                                        :is="part.marked ? 'strong' : 'span'"
                                        v-for="(part, index) in markWords(sentence.text, [word.word, word.plural])"
                                        :key="index"
                                        :class="part.marked && 'font-bold text-link'"
                                        >{{ part.text }}</component
                                    ></span
                                >
                                <span v-if="sentence.translation" lang="ru" class="text-muted">{{ sentence.translation }}</span>
                            </li>
                        </ul>
                        <p v-else class="rounded-xl bg-paper px-[18px] py-3.5">
                            No sentences yet. Add one to practise this word in more tasks.
                        </p>
                    </section>
                    <div v-if="word.tags.length" class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 font-semibold text-muted">{{ word.tags.length === 1 ? 'Tag' : 'Tags' }}</span>
                        <Link
                            v-for="tag in word.tags"
                            :key="tag.id"
                            :href="`/words?tag=${tag.id}`"
                            class="rounded-[18px] border-[1.5px] border-field px-3.5 py-[5px] hover:bg-paper"
                            >{{ tag.name }}</Link
                        >
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <UiButton :busy="starting" @click="practise">Practise this word</UiButton>
                        <UiButton variant="soft" @click="findInNotes">Find in notes</UiButton>
                        <UiButton href="/words/create" variant="soft">Add new word</UiButton>
                    </div>
                </div>

                <form v-else novalidate class="flex flex-col gap-[18px]" @submit.prevent="save">
                    <h2 class="text-[26px] font-bold">Edit word</h2>
                    <WordFields :form="form" :tags="tags" :word-id="word.id" word-label="Word" />
                    <div class="flex gap-3">
                        <UiButton type="submit" :busy="form.processing">Save changes</UiButton>
                        <UiButton variant="paper" @click="cancel">Cancel</UiButton>
                    </div>
                </form>
            </main>
        </div>
    </AppLayout>
</template>
