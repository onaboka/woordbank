export interface TextPart {
    text: string;
    marked: boolean;
}

const escape = (text: string) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/** Splits a sentence so that the given words can be shown in colour. */
export function markWords(sentence: string, words: (string | null)[]): TextPart[] {
    const wanted = words.filter((word): word is string => !!word).map(escape);
    if (!wanted.length) return [{ text: sentence, marked: false }];

    const pattern = new RegExp(`(?<![\\p{L}\\p{N}])(${wanted.join('|')})(?![\\p{L}\\p{N}])`, 'giu');
    return sentence
        .split(pattern)
        .map((text, index) => ({ text, marked: index % 2 === 1 }))
        .filter((part) => part.text);
}
