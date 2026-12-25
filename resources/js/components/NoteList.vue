<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import UiButton from '@/components/UiButton.vue';
import { loadNoteView, saveNoteView, type NoteSort } from '@/lib/noteView';
import { languageNames, type Language, type NoteItem } from '@/types';

const props = defineProps<{ notes: NoteItem[]; current?: number }>();

const saved = loadNoteView();
const language = ref(saved.language);
const sort = ref<NoteSort>(saved.sort);
watch([language, sort], () => saveNoteView({ language: language.value, sort: sort.value }));

// A note that was just saved in another language must not disappear from the list.
watch(
    () => ({ code: props.notes.find((note) => note.id === props.current)?.language, total: props.notes.length }),
    (now, before) => {
        const removed = now.total < before.total;
        if (!removed && now.code && language.value !== 'all' && now.code !== language.value) language.value = 'all';
    },
);

const codes = Object.keys(languageNames) as Language[];
const filters: { value: Language | 'all'; label: string }[] = [
    { value: 'all', label: 'All' },
    ...codes.map((value) => ({ value, label: languageNames[value] })),
];

/** The server sends the newest notes first. */
const sorted = computed(() => {
    const notes = [...props.notes];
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
        <div v-if="!groups.length && language !== 'all'" class="flex flex-col items-start gap-3 rounded-xl bg-paper p-5">
            <p>You have no notes in {{ languageNames[language] }}.</p>
            <UiButton variant="white" size="sm" @click="language = 'all'">Show all notes</UiButton>
        </div>
        <section v-for="group in groups" :key="group.name" class="mt-2">
            <h3 class="flex items-baseline gap-2 border-b border-line pb-1.5 text-lg font-bold text-blue">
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
                        <span class="block font-semibold" :lang="item.language ?? undefined">{{ item.title }}</span>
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
