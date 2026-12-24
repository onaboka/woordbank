import type { Language } from '@/types';

const locales: Record<Language, string> = { en: 'en-GB', nl: 'nl-NL' };

export const canSpeak = typeof window !== 'undefined' && 'speechSynthesis' in window;

export function speak(text: string, language: Language): void {
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = locales[language];
    utterance.voice = speechSynthesis.getVoices().find((voice) => voice.lang.replace('_', '-').startsWith(language)) ?? null;
    speechSynthesis.cancel();
    speechSynthesis.speak(utterance);
}
