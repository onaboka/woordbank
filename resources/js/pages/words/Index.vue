<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import LangBadge from '@/components/LangBadge.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import StatusMessage from '@/components/StatusMessage.vue';
import TagChip from '@/components/TagChip.vue';
import UiButton from '@/components/UiButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Language, Tag } from '@/types';

interface Row {
    id: number;
    word: string;
    language: Language;
    translation: string;
    tags: string[];
    added: string;
    group: string;
}

const props = defineProps<{
    words: { data: Row[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    filters: { q: string; language: Language | null; tag: number | null; sort: 'az' | 'za' | 'new' };
    counts: { en: number; nl: number };
    tags: Tag[];
}>();

const languages = [
    { value: 'all' as const, label: 'All' },
    { value: 'en' as const, label: 'English' },
    { value: 'nl' as const, label: 'Dutch' },
];

const query = ref(props.filters.q);
const language = ref<Language | 'all'>(props.filters.language ?? 'all');
const tag = ref(props.filters.tag);
const sort = ref(props.filters.sort);
const loading = ref(false);

const total = computed(() => props.counts.en + props.counts.nl);
const groups = computed(() => {
    const result: { name: string; words: Row[] }[] = [];
    for (const word of props.words.data) {
        const last = result.at(-1);
        if (last?.name === word.group) last.words.push(word);
        else result.push({ name: word.group, words: [word] });
    }
    return result;
});

function load() {
    clearTimeout(timer);
    const data: Record<string, string> = {};
    if (query.value.trim()) data.q = query.value.trim();
    if (language.value !== 'all') data.language = language.value;
    if (tag.value) data.tag = String(tag.value);
    if (sort.value !== 'az') data.sort = sort.value;
    router.get('/words', data, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
    });
}

let timer: ReturnType<typeof setTimeout> | undefined;
watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(load, 300);
});
watch([language, tag, sort], load);
onBeforeUnmount(() => clearTimeout(timer));

function reset() {
    query.value = '';
    language.value = 'all';
    tag.value = null;
    load();
}

const toRemove = ref<Row | null>(null);
const removing = ref(false);
function remove() {
    router.delete(`/words/${toRemove.value!.id}?stay=1`, {
        preserveScroll: true,
        onStart: () => (removing.value = true),
        onFinish: () => {
            removing.value = false;
            toRemove.value = null;
        },
    });
}
</script>

<template>
    <AppLayout title="My vocabulary" active="vocabulary">
        <section class="px-screen bg-panel py-[clamp(24px,3.4vw,44px)]">
            <div class="mx-auto flex max-w-[1168px] flex-wrap items-end justify-between gap-x-8 gap-y-5">
                <div class="min-w-0">
                    <h1 class="font-display text-[clamp(28px,3.4vw,44px)] leading-[1.1] font-semibold">My vocabulary</h1>
                    <p class="mt-2.5 text-lg">
                        {{ total }} {{ total === 1 ? 'word' : 'words' }}: {{ counts.en }} English, {{ counts.nl }} Dutch
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <UiButton href="/practice" variant="white">Practise words</UiButton>
                    <UiButton href="/words/create"><AppIcon name="plus" />Add word</UiButton>
                </div>
            </div>
        </section>

        <main class="px-screen mx-auto w-full max-w-[1280px] pt-7 pb-16">
            <StatusMessage class="mb-5 empty:hidden" />

            <div v-if="total === 0" class="rounded-[14px] bg-paper px-6 py-10 text-center">
                <h2 class="text-2xl font-bold">Your vocabulary is empty</h2>
                <p class="mx-auto mt-1.5 mb-5 max-w-[46ch] text-lg">Add your first word, or write a note and pick words from it.</p>
                <div class="flex flex-wrap justify-center gap-3">
                    <UiButton href="/words/create">Add word</UiButton>
                    <UiButton href="/notes" variant="white">Write a note</UiButton>
                </div>
            </div>

            <template v-else>
                <div class="flex flex-wrap items-end gap-x-6 gap-y-4">
                    <div class="flex min-w-0 flex-[1_1_260px] flex-col gap-1.5">
                        <label for="search" class="font-semibold">Search</label>
                        <input id="search" v-model="query" type="search" placeholder="Word or translation" class="field min-h-[48px]" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="font-semibold">Language</span>
                        <SegmentedControl v-model="language" label="Language" :options="languages" />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="sort" class="font-semibold">Sort by</label>
                        <select id="sort" v-model="sort" class="field min-h-[48px]">
                            <option value="az">A to Z</option>
                            <option value="za">Z to A</option>
                            <option value="new">Last added</option>
                        </select>
                    </div>
                </div>

                <div role="group" aria-label="Tags" class="mt-[18px] flex flex-wrap items-center gap-2">
                    <span class="mr-1.5 font-semibold">Tags</span>
                    <TagChip :on="tag === null" @click="tag = null">All</TagChip>
                    <TagChip v-for="item in tags" :key="item.id" :on="tag === item.id" @click="tag = item.id">{{ item.name }}</TagChip>
                    <Link href="/tags" class="flex min-h-[44px] items-center px-2 underline hover:text-link">Edit tags</Link>
                </div>

                <p role="status" class="sr-only">{{ loading ? 'Loading words' : '' }}</p>

                <div v-if="!words.data.length" class="mt-8 rounded-[14px] bg-paper px-6 py-10 text-center">
                    <p class="mb-3.5 text-lg">No words match these filters.</p>
                    <UiButton size="md" @click="reset">Clear filters</UiButton>
                </div>

                <div class="mt-4 transition-opacity" :class="loading && 'opacity-50'" :aria-busy="loading">
                    <section
                        v-for="group in groups"
                        :key="group.name"
                        class="flex flex-wrap gap-x-5 border-b border-line py-3.5"
                    >
                        <h2
                            class="flex-[0_0_104px] pt-2.5 font-display leading-[1.2] font-semibold text-link"
                            :class="filters.sort === 'new' ? 'text-base' : 'text-[30px]'"
                        >
                            {{ group.name }}
                        </h2>
                        <ul class="min-w-0 flex-[999_1_280px]">
                            <li v-for="word in group.words" :key="word.id" class="flex items-center gap-3 py-2">
                                <Link
                                    :href="`/words/${word.id}`"
                                    class="flex min-h-[48px] min-w-0 flex-auto flex-wrap items-center gap-x-4 gap-y-0.5 [overflow-wrap:anywhere] hover:text-link"
                                >
                                    <span class="min-w-0 flex-[1_1_210px] text-xl font-semibold">
                                        <span :lang="word.language">{{ word.word }}</span>
                                        <LangBadge :language="word.language" class="ml-2.5 align-[3px]" />
                                    </span>
                                    <span lang="ru" class="min-w-0 flex-[1_1_190px] text-ink">{{ word.translation }}</span>
                                    <span class="flex-[0_1_190px] text-sm text-muted">
                                        {{ word.tags.length ? `${word.tags.join(', ')}, added` : 'Added' }} {{ word.added }}
                                    </span>
                                </Link>
                                <div class="flex flex-none max-sm:-mr-2 sm:gap-3">
                                    <Link
                                        :href="`/words/${word.id}?edit=1`"
                                        :aria-label="`Edit ${word.word}`"
                                        class="flex size-11 items-center justify-center rounded-[10px] hover:bg-paper"
                                        ><AppIcon name="edit"
                                    /></Link>
                                    <button
                                        type="button"
                                        :aria-label="`Remove ${word.word}`"
                                        class="flex size-11 items-center justify-center rounded-[10px] text-danger hover:bg-danger-soft"
                                        @click="toRemove = word"
                                    >
                                        <AppIcon name="trash" />
                                    </button>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>

                <nav v-if="words.last_page > 1" aria-label="Pages" class="mt-6 flex flex-wrap items-center justify-center gap-4">
                    <UiButton v-if="words.prev_page_url" :href="words.prev_page_url" variant="paper" size="sm">Previous</UiButton>
                    <span>Page {{ words.current_page }} of {{ words.last_page }}</span>
                    <UiButton v-if="words.next_page_url" :href="words.next_page_url" variant="paper" size="sm">Next</UiButton>
                </nav>
            </template>
        </main>

        <ConfirmDialog
            v-if="toRemove"
            :title="`Remove “${toRemove.word}”?`"
            text="Its sentences are removed too."
            :busy="removing"
            @confirm="remove"
            @cancel="toRemove = null"
        />
    </AppLayout>
</template>
