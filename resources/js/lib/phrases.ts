/** One tapped word, or several words next to each other, on one line of a note. */
export interface Phrase {
    row: number;
    /** first and last word on the line */
    from: number;
    to: number;
    /** The user split it or changed it, so new taps next to it do not join it. */
    fixed: boolean;
}

export const MAX_PHRASE = 100;

/** Removes punctuation around a word or a phrase. */
export const clean = (text: string) => text.replace(/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/gu, '');

export const phraseText = (tokens: string[], phrase: Pick<Phrase, 'from' | 'to'>) =>
    clean(tokens.slice(phrase.from, phrase.to + 1).join(' '));

export const hasWord = (phrase: Phrase, row: number, column: number) =>
    phrase.row === row && phrase.from <= column && column <= phrase.to;

/** A comma or a full stop ends a phrase, and so does a lonely dash. */
const endsHere = (token: string) => /[,.;:!?…]["'”’»)]*$/u.test(token) || !clean(token);

/** What a tap on a word does: which phrases go away and which ones come instead. */
export function tap(phrases: Phrase[], tokens: string[], row: number, column: number): { gone: Phrase[]; added: Phrase[] } {
    const hit = phrases.find((phrase) => hasWord(phrase, row, column));
    if (hit) {
        const rest = [
            { ...hit, to: column - 1 },
            { ...hit, from: column + 1 },
        ].filter((part) => part.from <= part.to);
        return { gone: [hit], added: rest };
    }

    const gone: Phrase[] = [];
    let joined: Phrase = { row, from: column, to: column, fixed: false };
    const before = phrases.find((phrase) => phrase.row === row && phrase.to === column - 1);
    const after = phrases.find((phrase) => phrase.row === row && phrase.from === column + 1);

    if (before && !before.fixed && !endsHere(tokens[column - 1])) {
        const wider = { ...joined, from: before.from };
        if (phraseText(tokens, wider).length <= MAX_PHRASE) {
            joined = wider;
            gone.push(before);
        }
    }
    if (after && !after.fixed && !endsHere(tokens[column])) {
        const wider = { ...joined, to: after.to };
        if (phraseText(tokens, wider).length <= MAX_PHRASE) {
            joined = wider;
            gone.push(after);
        }
    }
    return { gone, added: [joined] };
}
