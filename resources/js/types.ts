export type Language = 'en' | 'nl';
export type Article = 'de' | 'het';

export interface Tag {
    id: number;
    name: string;
}

export interface SharedProps {
    user: { id: number; name: string } | null;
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
