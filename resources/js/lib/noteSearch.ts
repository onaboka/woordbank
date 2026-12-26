import { ref } from 'vue';

export interface FoundNote {
    id: number;
    before: string;
    match: string;
    after: string;
}

export interface NoteSearchResult {
    /** other words from the vocabulary that were searched too */
    also: string[];
    notes: FoundNote[];
}

/** The search text stays when the user opens a note, and a word page can fill it in. */
export const noteQuery = ref('');
