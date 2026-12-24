<script setup lang="ts">
import { Link, type InertiaForm } from '@inertiajs/vue3';
import { nextTick, ref, watch } from 'vue';
import { requestJson } from '@/lib/http';
import type { Article, Tag, WordFormData } from '@/types';
import AppIcon from './AppIcon.vue';
import FormField from './FormField.vue';
import NewTag from './NewTag.vue';
import SegmentedControl from './SegmentedControl.vue';
import TagChip from './TagChip.vue';
import UiButton from './UiButton.vue';

const props = defineProps<{ form: InertiaForm<WordFormData>; tags: Tag[]; wordId?: number; wordLabel: string }>();

const languages = [
    { value: 'en' as const, label: 'English' },
    { value: 'nl' as const, label: 'Dutch' },
];
const articles = [
    { value: '' as const, label: 'None' },
    { value: 'de' as const, label: 'de' },
    { value: 'het' as const, label: 'het' },
];

const errors = (key: string) => (props.form.errors as Record<string, string | undefined>)[key];

// Warn about a duplicate while the user types.
const duplicate = ref<{ id: number; word: string; translation: string } | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => [props.form.language, props.form.word.trim()] as const,
    ([language, word]) => {
        duplicate.value = null;
        clearTimeout(timer);
        if (!word) return;
        timer = setTimeout(async () => {
            const query = new URLSearchParams({ language, word, ...(props.wordId ? { except: String(props.wordId) } : {}) });
            const result = await requestJson<{ duplicate: typeof duplicate.value }>(`/words/duplicate?${query}`).catch(() => null);
            if (language === props.form.language && word === props.form.word.trim()) duplicate.value = result?.duplicate ?? null;
        }, 400);
    },
);

// "Fill in with AI": empty fields are filled, text from the user is never replaced without asking.
type FillKey = 'translation' | 'description' | 'article' | 'plural' | 'sentence';
interface Suggestion {
    translation: string;
    description: string;
    article: Article | '';
    plural: string;
    sentence: string;
    sentence_translation: string;
}
const fillLabels: Record<FillKey, string> = {
    translation: 'Russian translation',
    description: 'Description',
    article: 'Article',
    plural: 'Plural',
    sentence: 'Sentence',
};
const filling = ref(false);
const hint = ref('');
const aiError = ref('');
const conflicts = ref<{ key: FillKey; value: string; apply: () => void }[]>([]);
const fromAi: Partial<Record<FillKey, string>> = {};

async function fill() {
    const { form } = props;
    if (!form.word.trim()) {
        document.getElementById('w-word')?.focus();
        aiError.value = 'Write a word first.';
        return;
    }
    const asked = { language: form.language, word: form.word.trim() };
    filling.value = true;
    aiError.value = hint.value = '';
    conflicts.value = [];
    try {
        const suggestion = await requestJson<Suggestion>('/ai/word', asked);
        if (asked.language !== form.language || asked.word !== form.word.trim()) {
            hint.value = 'You changed the word. Ask AI again.';
            return;
        }
        apply(suggestion);
    } catch (error) {
        aiError.value = (error as Error).message;
    } finally {
        filling.value = false;
    }
}

function apply(suggestion: Suggestion) {
    const { form } = props;
    if (!form.sentences.length) form.sentences.push({ text: '', translation: '' });

    const current = (key: FillKey) => (key === 'sentence' ? form.sentences[0].text : form[key]).trim();
    const write = (key: FillKey) => {
        if (key === 'sentence') form.sentences[0] = { text: suggestion.sentence, translation: suggestion.sentence_translation };
        else if (key === 'article') form.article = suggestion.article;
        else form[key] = suggestion[key];
        fromAi[key] = suggestion[key];
    };

    for (const key of Object.keys(fillLabels) as FillKey[]) {
        const value = suggestion[key];
        const typed = current(key);
        if (!value || value === typed) continue;
        // A sentence translation without a sentence is also text from the user.
        const free = !typed && (key !== 'sentence' || !form.sentences[0].translation.trim());
        if (free || typed === fromAi[key]) write(key);
        else {
            conflicts.value.push({
                key,
                value,
                apply: () => {
                    write(key);
                    dismiss(key);
                },
            });
        }
    }
    hint.value = 'Suggested by AI. Check everything before you save.';
}

const dismiss = (key: FillKey) => (conflicts.value = conflicts.value.filter((item) => item.key !== key));

async function addSentence() {
    props.form.sentences.push({ text: '', translation: '' });
    await nextTick();
    document.getElementById(`w-sen-${props.form.sentences.length - 1}`)?.focus();
}

function toggleTag(id: number) {
    const { form } = props;
    form.tags = form.tags.includes(id) ? form.tags.filter((tag) => tag !== id) : [...form.tags, id];
}

function selectNewTag(name: string) {
    const tag = props.tags.find((item) => item.name.toLowerCase() === name.toLowerCase());
    if (tag && !props.form.tags.includes(tag.id)) toggleTag(tag.id);
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <span class="font-semibold">Language</span>
        <SegmentedControl v-model="form.language" label="Language" :options="languages" />
        <span v-if="form.errors.language" role="alert" class="text-sm font-medium text-danger">{{ form.errors.language }}</span>
    </div>

    <div class="flex flex-col gap-1.5">
        <FormField v-slot="{ control }" id="w-word" :label="wordLabel" :error="form.errors.word">
            <div class="flex flex-wrap gap-2.5">
                <input
                    v-model="form.word"
                    v-bind="control"
                    :lang="form.language"
                    maxlength="100"
                    autocomplete="off"
                    class="field min-h-[52px] flex-[1_1_200px] text-xl font-semibold"
                />
                <UiButton variant="soft" :busy="filling" @click="fill">{{ filling ? 'AI is writing…' : 'Fill in with AI' }}</UiButton>
            </div>
        </FormField>
        <p v-if="duplicate" role="status" class="rounded-[10px] bg-almost-soft px-4 py-2.5 text-almost">
            You already have
            <Link :href="`/words/${duplicate.id}`" class="font-semibold underline">{{ duplicate.word }}</Link>
            (<span lang="ru">{{ duplicate.translation }}</span
            >) in this language.
        </p>
        <span role="status" class="text-sm text-muted empty:hidden">{{ hint }}</span>
        <p v-if="aiError" role="alert" class="rounded-[10px] bg-danger-soft px-4 py-2.5">{{ aiError }}</p>
        <section v-if="conflicts.length" aria-label="AI suggestions" class="rounded-xl bg-blue-soft px-4 py-3">
            <p class="font-semibold">You already wrote something here. Use the AI text instead?</p>
            <ul>
                <li v-for="item in conflicts" :key="item.key" class="flex flex-wrap items-center gap-x-4 gap-y-1.5 py-2">
                    <span class="min-w-0 flex-[1_1_200px] [overflow-wrap:anywhere]">
                        <span class="block text-sm text-muted">{{ fillLabels[item.key] }}</span
                        >{{ item.value }}
                    </span>
                    <span class="flex gap-2">
                        <UiButton size="sm" :aria-label="`Use AI text for ${fillLabels[item.key]}`" @click="item.apply">Use this</UiButton>
                        <UiButton variant="white" size="sm" :aria-label="`Keep my ${fillLabels[item.key]}`" @click="dismiss(item.key)"
                            >Keep mine</UiButton
                        >
                    </span>
                </li>
            </ul>
        </section>
    </div>

    <FormField v-slot="{ control }" id="w-ru" label="Russian translation" :error="form.errors.translation">
        <input v-model="form.translation" v-bind="control" lang="ru" maxlength="255" autocomplete="off" class="field" />
    </FormField>

    <div class="flex flex-wrap items-start gap-x-6 gap-y-5">
        <div v-if="form.language === 'nl'" class="flex flex-col gap-1.5">
            <span class="font-semibold">Article (nouns only)</span>
            <SegmentedControl v-model="form.article" label="Article" :options="articles" />
            <span v-if="form.errors.article" role="alert" class="text-sm font-medium text-danger">{{ form.errors.article }}</span>
        </div>
        <FormField v-slot="{ control }" id="w-plural" label="Plural" class="flex-[1_1_180px]" :error="form.errors.plural">
            <input v-model="form.plural" v-bind="control" :lang="form.language" maxlength="100" autocomplete="off" class="field" />
        </FormField>
    </div>

    <FormField v-slot="{ control }" id="w-desc" label="Description in English" :error="form.errors.description">
        <textarea v-model="form.description" v-bind="control" rows="2" maxlength="1000" class="field field-area" />
    </FormField>

    <fieldset class="flex min-w-0 flex-col gap-3">
        <legend class="sr-only">Sentences</legend>
        <div v-for="(sentence, index) in form.sentences" :key="index" class="flex flex-col gap-2">
            <FormField
                :id="`w-sen-${index}`"
                :label="index === 0 ? 'Sentence with this word' : `Sentence ${index + 1}`"
                :error="errors(`sentences.${index}.text`)"
            >
                <template #aside>
                    <button
                        v-if="form.sentences.length > 1"
                        type="button"
                        class="-my-2.5 flex size-11 items-center justify-center rounded-[10px] hover:bg-paper"
                        :aria-label="`Remove sentence ${index + 1}`"
                        @click="form.sentences.splice(index, 1)"
                    >
                        <AppIcon name="close" />
                    </button>
                </template>
                <template #default="{ control }">
                    <textarea v-model="sentence.text" v-bind="control" :lang="form.language" rows="2" maxlength="500" class="field field-area" />
                </template>
            </FormField>
            <input
                v-model="sentence.translation"
                lang="ru"
                maxlength="500"
                :aria-label="`Russian translation of sentence ${index + 1}`"
                placeholder="Russian translation (optional)"
                class="field"
            />
        </div>
        <UiButton variant="paper" size="sm" class="self-start" @click="addSentence"><AppIcon name="plus" />Add another sentence</UiButton>
    </fieldset>

    <div class="flex flex-col gap-2">
        <span id="tags-label" class="font-semibold">Tags</span>
        <div v-if="tags.length" role="group" aria-labelledby="tags-label" class="flex flex-wrap gap-2">
            <TagChip v-for="tag in tags" :key="tag.id" :on="form.tags.includes(tag.id)" @click="toggleTag(tag.id)">{{ tag.name }}</TagChip>
        </div>
        <details class="mt-1">
            <summary class="flex min-h-[44px] w-fit cursor-pointer items-center font-medium underline">Create a new tag</summary>
            <NewTag class="max-w-[420px]" @created="selectNewTag" />
        </details>
    </div>
</template>
