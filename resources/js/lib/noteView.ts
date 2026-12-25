import type { Language } from '@/types';

export type NoteSort = 'new' | 'old' | 'az';
export interface NoteView {
    language: Language | 'all';
    sort: NoteSort;
}

const KEY = 'woordbank.notes';

/** The chosen language and order of the notes list. The browser remembers them. */
export function loadNoteView(): NoteView {
    let saved: Partial<NoteView> | null = null;
    try {
        saved = JSON.parse(localStorage.getItem(KEY) ?? 'null');
    } catch {
        // Nothing useful was saved.
    }
    return {
        language: saved?.language === 'en' || saved?.language === 'nl' ? saved.language : 'all',
        sort: saved?.sort === 'old' || saved?.sort === 'az' ? saved.sort : 'new',
    };
}

export function saveNoteView(view: NoteView): void {
    try {
        localStorage.setItem(KEY, JSON.stringify(view));
    } catch {
        // The list still works, the choice is only not remembered.
    }
}
