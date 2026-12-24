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
