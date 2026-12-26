<?php

namespace App\Services;

use App\Models\Note;
use App\Models\User;
use App\Models\Word;
use Illuminate\Support\Str;

/**
 * Finds notes by a word. It also uses the vocabulary: "huis" finds its plural "huizen",
 * and the Russian translation "дом" finds "huis".
 */
class NoteSearch
{
    /** Shorter texts are the start of too many translations. */
    private const MIN_TRANSLATION = 3;

    private const MAX_TERMS = 50;

    /** Letters to show before and after the found word. */
    private const AROUND = 60;

    /** @return array{also: list<string>, notes: list<array{id: int, before: string, match: string, after: string}>} */
    public function find(User $user, string $query): array
    {
        $query = preg_replace('/\s+/u', ' ', trim($query));
        $terms = $this->terms($user, $query);
        $pattern = $this->startsWith($terms);

        $notes = $user->notes()->get(['id', 'body'])
            ->map(fn (Note $note): ?array => ($found = $this->excerpt($note->body, $pattern)) ? ['id' => $note->id, ...$found] : null)
            ->filter()
            ->values()
            ->all();

        return ['also' => array_slice($terms, 1), 'notes' => $notes];
    }

    /** @return list<string> the search text first, then words from the vocabulary */
    private function terms(User $user, string $query): array
    {
        $wanted = $this->plain($query);
        $translation = Str::length($query) >= self::MIN_TRANSLATION ? $this->startsWith([$query]) : null;

        return $user->words()->orderBy('id')->get(['id', 'word', 'plural', 'translation'])
            ->filter(fn (Word $word): bool => $this->plain($word->word) === $wanted
                || $this->plain((string) $word->plural) === $wanted
                || ($translation && preg_match($translation, $this->plain($word->translation)) === 1))
            ->flatMap(fn (Word $word): array => [$word->word, $word->plural])
            ->filter()
            ->prepend($query)
            ->unique(fn (string $term): string => $this->plain($term))
            ->take(self::MAX_TERMS)
            ->values()
            ->all();
    }

    /**
     * A word that starts with one of the terms: "trein" finds "treinen", but "is" does not find "this".
     *
     * @param  list<string>  $terms
     */
    private function startsWith(array $terms): string
    {
        $terms = array_map(fn (string $term): string => str_replace(' ', '\s+', preg_quote($this->plain($term), '/')), $terms);

        return '/(?<![\p{L}\p{N}])(?:'.implode('|', $terms).')[\p{L}\p{N}]*/u';
    }

    /** @return array{before: string, match: string, after: string}|null */
    private function excerpt(string $body, string $pattern): ?array
    {
        foreach (preg_split('/\R/u', $body) as $line) {
            if (! preg_match($pattern, $this->plain($line), $found, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            // Positions in letters, because upper and lower case can differ in bytes.
            $start = mb_strlen(substr($this->plain($line), 0, $found[0][1]));
            $length = mb_strlen($found[0][0]);
            $before = mb_substr($line, 0, $start);
            $after = mb_substr($line, $start + $length);

            return [
                'before' => mb_strlen($before) > self::AROUND ? '…'.mb_substr($before, -self::AROUND) : $before,
                'match' => mb_substr($line, $start, $length),
                'after' => Str::limit($after, self::AROUND, '…', preserveWords: false),
            ];
        }

        return null;
    }

    /** Ignores upper and lower case, and the difference between ё and е. Keeps the number of letters. */
    private function plain(string $text): string
    {
        return str_replace('ё', 'е', mb_convert_case($text, MB_CASE_LOWER_SIMPLE, 'UTF-8'));
    }
}
