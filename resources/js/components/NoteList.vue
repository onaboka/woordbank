<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import UiButton from '@/components/UiButton.vue';
import { requestJson } from '@/lib/http';
import { noteQuery, type NoteSearchResult } from '@/lib/noteSearch';
import { loadNoteView, saveNoteView, type NoteSort } from '@/lib/noteView';
import { languageNames, type Language, type NoteItem } from '@/types';

const props = defineProps<{ notes: NoteItem[]; current?: number }>();

const saved = loadNoteView();
const language = ref(saved.language);
const sort = ref<NoteSort>(saved.sort);
watch([language, sort], () => saveNoteView({ language: language.value, sort: sort.value }));

// A note that was just saved must not disappear from the list because of a filter or a search.
watch(
    () => ({ code: props.notes.find((note) => note.id === props.current)?.language, total: props.notes.length }),
    (now, before) => {
        const removed = now.total < before.total;
        if (!removed && now.code && language.value !== 'all' && now.code !== language.value) language.value = 'all';
        if (now.total > before.total) noteQuery.value = '';
    },
);

const codes = Object.keys(languageNames) as Language[];
const filters: { value: Language | 'all'; label: string }[] = [
    { value: 'all', label: 'All' },
    ...codes.map((value) => ({ value, label: languageNames[value] })),
];

// ---- search ----
const query = computed(() => noteQuery.value.trim());
const result = ref<NoteSearchResult | null>(null);
const searching = ref(false);
const searchError = ref('');
let timer: ReturnType<typeof setTimeout> | undefined;
let last = 0;

async function search() {
    const number = ++last;
    searchError.value = '';
    try {
        const answer = await requestJson<NoteSearchResult>(`/notes/search?q=${encodeURIComponent(query.value)}`);
        if (number === last) result.value = answer;
    } catch (error) {
        if (number !== last) return;
        result.value = null;
        searchError.value = (error as Error).message;
    } finally {
        if (number === last) searching.value = false;
    }
}

// The text of the notes can change too, after saving or removing.
watch(
    [query, () => props.notes],
    ([text], before) => {
        clearTimeout(timer);
        last++;
        searching.value = !!text;
        if (text) timer = setTimeout(search, before[0] === undefined ? 0 : 300);
        else {
            result.value = null;
            searchError.value = '';
        }
    },
    { immediate: true },
);
onBeforeUnmount(() => {
    clearTimeout(timer);
    last++;
});

const found = computed(() => (result.value ? new Map(result.value.notes.map((note) => [note.id, note])) : null));
const summary = computed(() => {
    if (!query.value || searching.value || !result.value) return '';
    const count = groups.value.reduce((total, group) => total + group.notes.length, 0);
    const also = result.value.also.length ? ` Also searched: ${result.value.also.join(', ')}.` : '';
    return count ? `Found ${count} ${count === 1 ? 'note' : 'notes'}.${also}` : '';
});

/** The server sends the newest notes first. */
const sorted = computed(() => {
    const notes = props.notes.filter((note) => !found.value || found.value.has(note.id));
    if (sort.value === 'old') notes.reverse();
    if (sort.value === 'az') notes.sort((a, b) => a.title.localeCompare(b.title));
    return notes;
});

const groups = computed(() =>
    [...codes, null]
        .filter((code) => language.value === 'all' || language.value === code)
        .map((code) => ({
            code,
            name: code ? languageNames[code] : 'No language yet',
            notes: sorted.value.filter((note) => note.language === code),
        }))
        .filter((group) => group.notes.length),
);

const toRemove = ref<NoteItem | null>(null);
const busy = ref(false);
/** The open note stays open, with its unsaved text, when another note is removed. */
const remove = () =>
    router.delete(`/notes/${toRemove.value!.id}`, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (busy.value = true),
        onFinish: () => {
            busy.value = false;
            toRemove.value = null;
        },
    });
</script>

<template>
    <p v-if="!notes.length" class="rounded-xl bg-paper p-5">You have no notes yet. Write your first one.</p>
    <template v-else>
        <div class="flex flex-col gap-1.5">
            <label for="note-search" class="font-semibold">Search in notes</label>
            <input
                id="note-search"
                v-model="noteQuery"
                type="search"
                maxlength="100"
                autocomplete="off"
                placeholder="Word or translation"
                aria-describedby="note-search-info"
                class="field min-h-[48px]"
            />
            <p id="note-search-info" role="status" class="text-sm text-muted [overflow-wrap:anywhere]">{{ summary }}</p>
            <p v-if="searchError" role="alert" class="rounded-[10px] bg-danger-soft px-4 py-2.5">{{ searchError }}</p>
        </div>
        <div class="flex flex-wrap items-end gap-x-5 gap-y-3">
            <SegmentedControl v-model="language" label="Show notes in" :options="filters" />
            <label class="flex items-center gap-2.5 font-semibold">
                Sort by
                <select v-model="sort" class="field w-auto font-normal">
                    <option value="new">Newest</option>
                    <option value="old">Oldest</option>
                    <option value="az">A to Z</option>
                </select>
            </label>
        </div>
        <div v-if="!groups.length && query && !searching" role="status" class="flex flex-col items-start gap-3 rounded-xl bg-paper p-5">
            <p class="[overflow-wrap:anywhere]">
                No {{ language === 'all' ? '' : languageNames[language] }} notes with “{{ query }}”.
            </p>
            <div class="flex flex-wrap gap-2.5">
                <UiButton variant="white" size="sm" @click="noteQuery = ''">Clear search</UiButton>
                <UiButton v-if="language !== 'all'" variant="white" size="sm" @click="language = 'all'">Search in all languages</UiButton>
            </div>
        </div>
        <div v-else-if="!groups.length && language !== 'all'" class="flex flex-col items-start gap-3 rounded-xl bg-paper p-5">
            <p>You have no notes in {{ languageNames[language] }}.</p>
            <UiButton variant="white" size="sm" @click="language = 'all'">Show all notes</UiButton>
        </div>
        <section
            v-for="group in groups"
            :key="group.name"
            class="mt-2 transition-opacity"
            :class="searching && 'opacity-50'"
            :aria-busy="searching"
        >
            <h3 class="flex items-baseline gap-2 border-b border-line pb-1.5 text-lg font-bold text-link">
                {{ group.name }}
                <span class="text-sm font-normal text-muted">{{ group.notes.length }} {{ group.notes.length === 1 ? 'note' : 'notes' }}</span>
            </h3>
            <ul>
                <li v-for="item in group.notes" :key="item.id" class="flex items-center gap-1 border-b border-line-soft">
                    <Link
                        :href="`/notes/${item.id}`"
                        :aria-current="item.id === current ? 'page' : undefined"
                        class="my-1 block min-w-0 flex-1 rounded-[10px] px-3 py-2.5 [overflow-wrap:anywhere]"
                        :class="item.id === current ? 'bg-paper' : 'hover:bg-paper'"
                    >
                        <!-- A search shows the sentence with the word instead of the first line of the note. -->
                        <span class="block font-semibold" :lang="item.language ?? undefined"
                            ><template v-if="found?.get(item.id)"
                                >{{ found.get(item.id)!.before }}<mark class="bg-transparent text-link underline">{{ found.get(item.id)!.match }}</mark
                                >{{ found.get(item.id)!.after }}</template
                            ><template v-else>{{ item.title }}</template></span
                        >
                        <span class="text-sm text-muted">{{ item.date }}</span>
                    </Link>
                    <button
                        type="button"
                        :aria-label="`Remove the note “${item.title}”`"
                        title="Remove note"
                        class="flex size-11 flex-none items-center justify-center rounded-[10px] text-danger hover:bg-danger-soft"
                        @click="toRemove = item"
                    >
                        <AppIcon name="trash" />
                    </button>
                </li>
            </ul>
        </section>
        <ConfirmDialog
            v-if="toRemove"
            title="Remove this note?"
            :text="`“${toRemove.title}” Words that you saved from it stay in your vocabulary.`"
            :busy="busy"
            @confirm="remove"
            @cancel="toRemove = null"
        />
    </template>
</template>
