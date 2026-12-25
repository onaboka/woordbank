export type Language = 'en' | 'nl';
export type Article = 'de' | 'het';

export interface Tag {
    id: number;
    name: string;
}

export interface NoteItem {
    id: number;
    title: string;
    /** empty for old notes, until the user chooses a language */
    language: Language | null;
    date: string;
}

export interface SharedProps {
    user: { id: number; name: string; photo: string | null } | null;
    demoAi: boolean;
    status: string | null;
    [key: string]: unknown;
}

export const languageNames: Record<Language, string> = { en: 'English', nl: 'Dutch' };

export interface SentenceData {
    text: string;
    translation: string;
}

/** The fields of the add and edit forms. */
export type WordFormData = {
    language: Language;
    word: string;
    translation: string;
    description: string;
    article: Article | '';
    plural: string;
    sentences: SentenceData[];
    tags: number[];
};

export interface Word {
    id: number;
    language: Language;
    word: string;
    translation: string;
    description: string | null;
    article: Article | null;
    plural: string | null;
    sentences: { id: number; text: string; translation: string | null }[];
    tags: Tag[];
    added: string;
}

export type TaskType = 'translate' | 'build' | 'question' | 'gap' | 'article';
export type Verdict = 'correct' | 'almost' | 'wrong';

export interface Feedback {
    /** null = the user asked to see the answer */
    answer: string | string[] | null;
    verdict: Verdict;
    explanation: string;
    corrected: string;
}

interface Prompts {
    translate: { language: Language; word: string; sentence: string | null };
    build: { language: Language; tokens: string[]; translation: string | null };
    question: { language: Language; before: string; marked: string; after: string };
    gap: { language: Language; before: string; after: string; options: string[] };
    article: { language: 'nl'; word: string; translation: string };
}

export type PracticeTask<T extends TaskType = TaskType> = {
    [K in T]: { id: number; position: number; type: K; prompt: Prompts[K]; feedback: Feedback | null };
}[T];

/** What every task screen gets from the task page. */
export interface TaskState {
    /** empty while the user is answering */
    feedback: Feedback | null;
    busy: boolean;
    /** a problem with the answer itself */
    error?: string;
    nextHref: string;
    nextLabel: string;
}
