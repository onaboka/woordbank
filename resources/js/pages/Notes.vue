<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FormField from '@/components/FormField.vue';
import NoteList from '@/components/NoteList.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import UiButton from '@/components/UiButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { requestJson } from '@/lib/http';
import { loadNoteView } from '@/lib/noteView';
import { clean, hasWord, phraseText, tap, type Phrase } from '@/lib/phrases';
import { languageNames, type Article, type Language, type NoteItem } from '@/types';

const props = defineProps<{
    note: { id: number; body: string; language: Language | null } | null;
    notes: NoteItem[];
}>();

type Mode = 'write' | 'pick';
/** A word or a phrase that will become a card. */
interface Pick extends Phrase {
    id: string;
    text: string;
    sentence: string;
    state: 'waiting' | 'ready' | 'failed';
    open: boolean;
    language: Language;
    word: string;
    translation: string;
    description: string;
    article: Article | '';
    plural: string;
}

interface KnownWord {
    id: number;
    word: string;
    translation: string;
}

/** A new note starts with the language of the list next to it. */
function startLanguage(): Language | '' {
    if (props.note) return props.note.language ?? '';
    const { language } = loadNoteView();
    return language === 'all' ? '' : language;
}

const form = useForm<{ body: string; language: Language | '' }>({ body: props.note?.body ?? '', language: startLanguage() });
const mode = ref<Mode>(props.note ? 'pick' : 'write');
const picks = ref<Pick[]>([]);
const aiError = ref('');
/** Words that were looked up in the vocabulary. null means the word is new. */
const known = ref<Record<string, KnownWord | null>>({});
const saving = useForm<{ words: object[] }>({ words: [] });

const isDirty = computed(
    () =>
        form.body.trim() !== (props.note?.body ?? '').trim() || (props.note !== null && form.language !== (props.note.language ?? '')),
);

// Another note was opened, or a new one was saved.
watch(
    () => props.note?.id,
    () => {
        form.body = props.note?.body ?? '';
        form.language = startLanguage();
        form.clearErrors();
        clearPicks();
        mode.value = props.note ? 'pick' : 'write';
    },
);
watch(() => form.body, clearPicks);

function clearPicks() {
    picks.value = [];
    known.value = {};
    aiError.value = '';
    saving.clearErrors();
}

function save(next: Mode) {
    const options = { onSuccess: () => (mode.value = next) };
    if (props.note) form.put(`/notes/${props.note.id}`, options);
    else form.post('/notes', options);
}

/** Going to "Pick words" saves the text first, so nothing gets lost. */
function changeMode(next: Mode) {
    if (next === 'pick' && (isDirty.value || !props.note)) save('pick');
    else mode.value = next;
}

const stopGuard = router.on('before', (event) => {
    const { method, url } = event.detail.visit;
    if (method === 'get' && url.pathname !== window.location.pathname && isDirty.value && !form.processing) {
        return window.confirm('Your note is not saved. Leave this page?');
    }
});
onBeforeUnmount(() => {
    stopGuard();
    clearTimeout(timer);
    clearTimeout(lookupTimer);
});

// ---- picking words ----
const lines = computed(() =>
    form.body
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean)
        .map((sentence) => ({ sentence, tokens: sentence.split(/\s+/) })),
);
const pickAt = (row: number, column: number) => picks.value.find((pick) => hasWord(pick, row, column));
const joinsPrevious = (row: number, column: number) => (pickAt(row, column)?.from ?? column) < column;

function makePick(phrase: Phrase): Pick {
    const { sentence, tokens } = lines.value[phrase.row];
    const text = phraseText(tokens, phrase);
    return reactive<Pick>({
        ...phrase,
        id: `${phrase.row}-${phrase.from}-${phrase.to}`,
        text,
        sentence,
        state: 'waiting',
        open: false,
        language: props.note?.language ?? 'nl',
        word: text.toLowerCase(),
        translation: '',
        description: '',
        article: '',
        plural: '',
    });
}

/** Puts new cards in the place of the old ones, and asks AI about the new cards. */
function replacePicks(gone: Phrase[], added: Phrase[]) {
    saving.clearErrors();
    const place = picks.value.findIndex((pick) => gone.includes(pick));
    const rest = picks.value.filter((pick) => !gone.includes(pick));
    rest.splice(place < 0 ? rest.length : place, 0, ...added.map(makePick));
    picks.value = rest;
    clearTimeout(timer);
    timer = setTimeout(suggest, 1000);
}

/** Words next to each other become one phrase. */
function toggle(row: number, column: number) {
    const { gone, added } = tap(picks.value, lines.value[row].tokens, row, column);
    replacePicks(gone, added);
}

function split(pick: Pick) {
    const words = Array.from({ length: pick.to - pick.from + 1 }, (_, index) => pick.from + index);
    replacePicks([pick], words.map((column) => ({ row: pick.row, from: column, to: column, fixed: true })));
}

function edit(pick: Pick) {
    pick.open = !pick.open;
    // Joining would throw away what the user typed.
    pick.fixed = true;
}

// Several quick taps become one AI request.
let timer: ReturnType<typeof setTimeout> | undefined;
let busy = false;
async function suggest() {
    const batch = picks.value.filter((pick) => pick.state === 'waiting').slice(0, 20);
    if (busy || !batch.length) return;

    busy = true;
    aiError.value = '';
    try {
        const { cards } = await requestJson<{ cards: Partial<Pick>[] }>('/ai/picks', {
            picks: batch.map(({ text, sentence }) => ({ text, sentence })),
        });
        batch.forEach((pick, index) => {
            const card = cards[index];
            if (pick.open) {
                // Keep what the user typed while AI was working.
                pick.translation ||= card.translation ?? '';
                pick.description ||= card.description ?? '';
            } else Object.assign(pick, card);
        });
        batch.forEach((pick) => (pick.state = 'ready'));
    } catch (error) {
        aiError.value = (error as Error).message;
        batch.forEach((pick) => (pick.state = 'failed'));
    } finally {
        busy = false;
        void suggest();
    }
}
function retry() {
    picks.value.filter((pick) => pick.state === 'failed' && !pick.translation).forEach((pick) => (pick.state = 'waiting'));
    void suggest();
}

// ---- words that are already in the vocabulary only get the new sentence ----
const keyOf = (pick: Pick) => `${pick.language} ${pick.word.trim().toLowerCase()}`;
const knownWord = (pick: Pick) => (pick.state === 'waiting' ? null : (known.value[keyOf(pick)] ?? null));
/** The same word was picked in another sentence, higher in the list. */
const pickedAbove = (index: number) => {
    const pick = picks.value[index];
    return pick.state !== 'waiting' && picks.value.slice(0, index).some((other) => other.state !== 'waiting' && keyOf(other) === keyOf(pick));
};
const onlySentence = (index: number) => !!knownWord(picks.value[index]) || pickedAbove(index);

let lookupTimer: ReturnType<typeof setTimeout> | undefined;
watch(
    () => [...new Set(picks.value.filter((pick) => pick.state !== 'waiting' && pick.word.trim()).map(keyOf))].join('\n'),
    () => {
        clearTimeout(lookupTimer);
        lookupTimer = setTimeout(lookUp, 300);
    },
);
async function lookUp() {
    const unknown = new Map(
        picks.value.filter((pick) => pick.state !== 'waiting' && pick.word.trim() && !(keyOf(pick) in known.value)).map((pick) => [keyOf(pick), pick]),
    );
    await Promise.all(
        [...unknown].map(async ([key, { language, word }]) => {
            const query = new URLSearchParams({ language, word: word.trim() });
            // Without an answer the server still does the right thing when saving.
            const result = await requestJson<{ duplicate: KnownWord | null }>(`/words/duplicate?${query}`).catch(() => null);
            if (result) known.value[key] = result.duplicate;
        }),
    );
}

const saveLabel = computed(() => {
    const total = picks.value.length;
    const sentences = picks.value.filter((_, index) => onlySentence(index)).length;
    if (sentences === total) return total === 1 ? 'Add sentence to this word' : `Add ${total} sentences`;
    if (sentences) return 'Save all to vocabulary';
    return `Save ${total} ${total === 1 ? 'word' : 'words'} to vocabulary`;
});

const waiting = computed(() => picks.value.some((pick) => pick.state === 'waiting'));
const errorsOf = (index: number) =>
    Object.fromEntries(
        Object.entries(saving.errors as Record<string, string>)
            .filter(([key]) => key.startsWith(`words.${index}.`))
            .map(([key, message]) => [key.split('.')[2], message]),
    );

function savePicks() {
    saving.words = picks.value.map((pick) => {
        const { language, word, description, article, plural, sentence } = pick;
        // The server does not change a known word, so its own translation is enough here.
        const same = picks.value.find((other) => other.translation && keyOf(other) === keyOf(pick));
        const translation = pick.translation || knownWord(pick)?.translation || same?.translation || '';
        return { language, word, translation, description, article, plural, sentence };
    });
    saving.post('/words/batch', {
        onError: () =>
            picks.value.forEach((pick, index) => {
                if (Object.keys(errorsOf(index)).length) pick.open = true;
            }),
    });
}

const removing = ref(false);
const noteLanguages = (Object.keys(languageNames) as Language[]).map((value) => ({ value, label: languageNames[value] }));
const modes = [
    { value: 'write' as const, label: 'Write' },
    { value: 'pick' as const, label: 'Pick words' },
];
</script>

<template>
    <AppLayout title="Notes" active="notes">
        <div class="flex flex-1 flex-wrap">
            <main class="px-screen flex min-w-0 flex-[1.5_1_340px] flex-col gap-5 bg-panel pt-[clamp(24px,3vw,40px)] pb-12">
                <div class="flex flex-wrap items-center justify-between gap-3.5">
                    <h1 class="font-display text-[clamp(28px,3vw,38px)] leading-[1.12] font-semibold">Notes</h1>
                    <SegmentedControl :model-value="mode" label="Mode" tone="sun" :options="modes" @update:model-value="changeMode" />
                </div>

                <div v-if="mode === 'pick'" class="flex flex-col gap-4">
                    <p class="text-lg">Tap the words you want to save. Words next to each other become one phrase. The whole sentence is saved too.</p>
                    <div
                        class="flex flex-col gap-3.5 rounded-2xl bg-surface p-[clamp(18px,2.4vw,32px)] shadow-[0_6px_0_var(--color-sun-shadow)]"
                    >
                        <div v-for="(line, row) in lines" :key="row" class="flex flex-wrap gap-x-0.5 gap-y-1.5">
                            <template v-for="(token, column) in line.tokens" :key="column">
                                <button
                                    v-if="clean(token)"
                                    type="button"
                                    :aria-pressed="!!pickAt(row, column)"
                                    class="min-h-[44px] max-w-full rounded-lg px-2 text-xl [overflow-wrap:anywhere]"
                                    :class="[
                                        pickAt(row, column) ? 'bg-blue font-semibold text-white' : 'hover:bg-paper',
                                        joinsPrevious(row, column) && '-ml-0.5 rounded-l-none',
                                        joinsPrevious(row, column + 1) && 'rounded-r-none',
                                    ]"
                                    @click="toggle(row, column)"
                                >
                                    {{ token }}
                                </button>
                                <span v-else class="flex min-h-[44px] items-center px-1 text-xl">{{ token }}</span>
                            </template>
                        </div>
                    </div>
                </div>

                <form v-else class="flex flex-col gap-2.5" @submit.prevent="save('write')">
                    <div class="mb-1.5 flex flex-col gap-1.5">
                        <span aria-hidden="true" class="font-semibold">Language of this note</span>
                        <SegmentedControl
                            v-model="form.language"
                            label="Language of this note"
                            tone="sun"
                            :options="noteLanguages"
                            @update:model-value="form.clearErrors('language')"
                        />
                        <p v-if="form.errors.language" role="alert" class="font-semibold text-wrong">{{ form.errors.language }}</p>
                    </div>
                    <label for="note" class="text-lg">Write or paste your sentences, one on each line.</label>
                    <textarea
                        id="note"
                        v-model="form.body"
                        :lang="form.language || undefined"
                        rows="11"
                        maxlength="10000"
                        :aria-invalid="form.errors.body ? 'true' : undefined"
                        :aria-describedby="form.errors.body ? 'note-error' : undefined"
                        class="w-full resize-y rounded-2xl bg-surface p-6 text-xl leading-[1.7] shadow-[0_6px_0_var(--color-sun-shadow)]"
                    />
                    <p v-if="form.errors.body" id="note-error" role="alert" class="mt-2 font-semibold text-wrong">{{ form.errors.body }}</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <UiButton type="submit" :busy="form.processing">Save note</UiButton>
                        <UiButton v-if="note" variant="white" @click="removing = true">Remove note</UiButton>
                    </div>
                </form>
            </main>

            <aside class="flex min-w-0 flex-[1_1_320px] flex-col gap-3.5 px-[clamp(16px,3.4vw,44px)] pt-[clamp(24px,3vw,40px)] pb-12">
                <StatusMessage class="empty:hidden" />

                <template v-if="mode === 'pick'">
                    <h2 class="text-[26px] leading-[1.3] font-bold">Words to save</h2>
                    <p v-if="!picks.length" class="rounded-xl bg-paper p-5">Nothing picked yet. Tap a word in your note.</p>
                    <div v-if="aiError" role="alert" class="flex flex-col items-start gap-2.5 rounded-xl bg-danger-soft p-4">
                        <span>{{ aiError }} You can also fill in the words yourself.</span>
                        <UiButton variant="white" size="sm" @click="retry">Ask AI again</UiButton>
                    </div>
                    <form novalidate @submit.prevent="savePicks">
                        <ul>
                            <li v-for="(pick, index) in picks" :key="pick.id" class="border-b border-line-soft py-3.5">
                                <div class="flex items-start gap-1">
                                    <div class="min-w-0 flex-1 [overflow-wrap:anywhere]">
                                        <div class="text-xl font-semibold" :lang="pick.language">{{ pick.word }}</div>
                                        <div v-if="pick.state === 'waiting' && !pick.translation" role="status" class="text-muted">
                                            AI adds the translation…
                                        </div>
                                        <div v-else lang="ru">{{ knownWord(pick)?.translation || pick.translation || '—' }}</div>
                                        <div class="text-sm text-muted">{{ pick.sentence }}</div>
                                        <p
                                            v-if="onlySentence(index)"
                                            role="status"
                                            class="mt-2 rounded-[10px] bg-blue-soft px-3 py-2 text-sm text-blue-ink"
                                        >
                                            {{ knownWord(pick) ? 'This word is in your vocabulary.' : 'You picked this word above.' }}
                                            The new sentence will be added to it.
                                        </p>
                                        <button
                                            v-if="pick.to > pick.from"
                                            type="button"
                                            class="min-h-[44px] font-semibold text-blue-ink underline hover:text-link"
                                            @click="split(pick)"
                                        >
                                            Split into words
                                        </button>
                                    </div>
                                    <button
                                        type="button"
                                        :aria-label="`Edit ${pick.word}`"
                                        :aria-expanded="pick.open"
                                        class="flex size-11 flex-none items-center justify-center rounded-[10px] hover:bg-paper"
                                        @click="edit(pick)"
                                    >
                                        <AppIcon name="edit" />
                                    </button>
                                    <button
                                        type="button"
                                        :aria-label="`Remove ${pick.word}`"
                                        class="flex size-11 flex-none items-center justify-center rounded-[10px] hover:bg-paper"
                                        @click="replacePicks([pick], [])"
                                    >
                                        <AppIcon name="close" />
                                    </button>
                                </div>
                                <p v-if="errorsOf(index).sentence" role="alert" class="mt-2 font-semibold text-wrong">{{ errorsOf(index).sentence }}</p>
                                <div v-if="pick.open" class="mt-3 flex flex-col gap-3.5">
                                    <FormField v-slot="{ control }" :id="`p-lang-${pick.id}`" label="Language" :error="errorsOf(index).language">
                                        <select v-model="pick.language" v-bind="control" class="field">
                                            <option v-for="(name, code) in languageNames" :key="code" :value="code">{{ name }}</option>
                                        </select>
                                    </FormField>
                                    <FormField v-slot="{ control }" :id="`p-word-${pick.id}`" label="Word" :error="errorsOf(index).word">
                                        <input v-model="pick.word" v-bind="control" :lang="pick.language" maxlength="100" class="field" />
                                    </FormField>
                                    <!-- A known word does not change here. -->
                                    <template v-if="!onlySentence(index)">
                                        <FormField
                                            v-slot="{ control }"
                                            :id="`p-ru-${pick.id}`"
                                            label="Russian translation"
                                            :error="errorsOf(index).translation"
                                        >
                                            <input v-model="pick.translation" v-bind="control" lang="ru" maxlength="255" class="field" />
                                        </FormField>
                                        <FormField
                                            v-slot="{ control }"
                                            :id="`p-desc-${pick.id}`"
                                            label="Description in English"
                                            :error="errorsOf(index).description"
                                        >
                                            <textarea v-model="pick.description" v-bind="control" rows="2" maxlength="1000" class="field field-area" />
                                        </FormField>
                                    </template>
                                </div>
                            </li>
                        </ul>
                        <UiButton v-if="picks.length" type="submit" :busy="saving.processing || waiting" class="mt-5 w-full">
                            {{ saveLabel }}
                        </UiButton>
                    </form>
                </template>

                <h2 class="text-[26px] leading-[1.3] font-bold" :class="mode === 'pick' && 'mt-6'">My notes</h2>
                <NoteList :notes="notes" :current="note?.id" />
                <UiButton v-if="note" href="/notes/create" variant="soft" class="self-start"><AppIcon name="plus" />New note</UiButton>
            </aside>
        </div>
        <ConfirmDialog
            v-if="removing && note"
            title="Remove this note?"
            text="Words that you saved from it stay in your vocabulary."
            @confirm="router.delete(`/notes/${note.id}`, { onFinish: () => (removing = false) })"
            @cancel="removing = false"
        />
    </AppLayout>
</template>
