<script setup lang="ts">
import { computed, ref } from 'vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import UiButton from '@/components/UiButton.vue';
import { fetchFile, saveFiles } from '@/lib/download';
import { languageNames, type Language } from '@/types';

const props = defineProps<{ counts: Record<Language, number> }>();

const all = Object.keys(languageNames) as Language[];
const languages: { value: Language | 'both'; label: string }[] = [
    ...all.map((value) => ({ value, label: languageNames[value] })),
    { value: 'both', label: 'Both' },
];
const formats: { value: 'csv' | 'json'; label: string }[] = [
    { value: 'csv', label: 'CSV' },
    { value: 'json', label: 'JSON' },
];

const language = ref<Language | 'both'>('both');
const format = ref<'csv' | 'json'>('csv');

/** One file for each chosen language that has words. */
const files = computed(() => (language.value === 'both' ? all : [language.value]).filter((code) => props.counts[code] > 0));

const summary = computed(() => {
    if (!files.value.length) return 'There are no words to export yet.';
    const parts = files.value.map((code) => `${languageNames[code]} (${props.counts[code]} ${props.counts[code] === 1 ? 'word' : 'words'})`);
    return `${files.value.length === 1 ? '1 file' : `${files.value.length} files`}: ${parts.join(' and ')}.`;
});

const busy = ref(false);
const error = ref('');

async function download() {
    error.value = '';
    busy.value = true;
    try {
        await saveFiles(await Promise.all(files.value.map((code) => fetchFile(`/profile/export/${code}/${format.value}`))));
    } catch {
        error.value = 'The export did not work. Reload the page and try again.';
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section aria-labelledby="export-title" class="flex flex-col gap-[18px] border-t border-line pt-7">
        <div>
            <h2 id="export-title" class="text-2xl font-bold">Export your words</h2>
            <p class="mt-1.5 max-w-[60ch]">Save your words with their translations, sentences and tags. Each language gets its own file.</p>
        </div>
        <div class="flex flex-wrap gap-x-7 gap-y-[18px]">
            <div class="flex flex-col gap-1.5">
                <span aria-hidden="true" class="font-semibold">Language</span>
                <SegmentedControl v-model="language" label="Language to export" :options="languages" />
            </div>
            <div class="flex flex-col gap-1.5">
                <span aria-hidden="true" class="font-semibold">File type</span>
                <SegmentedControl v-model="format" label="File type" :options="formats" />
            </div>
        </div>
        <p aria-live="polite" class="text-muted">{{ summary }}</p>
        <p v-if="error" role="alert" class="rounded-[10px] bg-danger-soft px-4 py-2.5 font-medium text-danger">{{ error }}</p>
        <div>
            <UiButton :disabled="!files.length" :busy="busy" @click="download">
                {{ files.length > 1 ? `Download ${files.length} files` : 'Download file' }}
            </UiButton>
        </div>
    </section>
</template>
