<?php

namespace App\Services\Practice;

use Illuminate\Support\Str;

/** Finds and cuts words in a sentence. */
class SentenceText
{
    /** Words that belong to the noun after them: "a delay", "mijn fiets". */
    private const DETERMINERS = ['the', 'a', 'an', 'my', 'your', 'his', 'her', 'our', 'their', 'this', 'that', 'these', 'those', 'de', 'het', 'een', 'mijn', 'jouw', 'je', 'uw', 'haar', 'ons', 'onze', 'hun', 'dit', 'dat', 'deze', 'die'];

    /**
     * The words of a sentence without punctuation. The first one loses its capital
     * letter, because that would show where it belongs.
     *
     * @return list<string>
     */
    public static function tokens(string $sentence): array
    {
        $tokens = array_map(
            fn (string $token) => preg_replace('/^[^\p{L}\p{N}\'’]+|[^\p{L}\p{N}\'’]+$/u', '', $token),
            preg_split('/\s+/u', trim($sentence)) ?: [],
        );
        $tokens = array_values(array_filter($tokens, fn (string $token) => preg_match('/[\p{L}\p{N}]/u', $token) === 1));

        if ($tokens && ! preg_match('/^(I|I[\'’].*|\p{Lu}{2,})$/u', $tokens[0])) {
            $tokens[0] = Str::lcfirst($tokens[0]);
        }

        return $tokens;
    }

    /**
     * Splits a sentence around the first of these words that is in it.
     *
     * @param  list<?string>  $words
     * @return array{before: string, match: string, after: string}|null
     */
    public static function find(string $sentence, array $words): ?array
    {
        foreach (array_filter($words) as $word) {
            if (preg_match('/^(.*?)(?<![\p{L}\p{N}])('.preg_quote($word, '/').')(?![\p{L}\p{N}])(.*)$/uis', $sentence, $parts)) {
                return ['before' => $parts[1], 'match' => $parts[2], 'after' => $parts[3]];
            }
        }

        return null;
    }

    /**
     * Chooses the words that the user must ask about: the saved word (also in another
     * form, like "borrowed"), or else the end of the sentence.
     *
     * @return array{before: string, match: string, after: string}|null
     */
    public static function mark(string $sentence, string $word, ?string $plural): ?array
    {
        $tokens = self::tokens($sentence);

        if (count($tokens) < 3 || str_ends_with(rtrim($sentence, ' "”»'), '?')) {
            return null;
        }

        $parts = self::find($sentence, [$word, $plural]);

        if ($parts === null) {
            $start = Str::lower(Str::substr($word, 0, max(4, Str::length($word) - 2)));
            $similar = collect($tokens)->first(fn (string $token) => Str::startsWith(Str::lower($token), $start));
            $parts = self::find($sentence, [$similar, end($tokens)]);
        }

        if ($parts && preg_match('/^(.*?)(\p{L}+\s+)$/us', $parts['before'], $previous)
            && in_array(Str::lower(trim($previous[2])), self::DETERMINERS, true)) {
            $parts = ['before' => $previous[1], 'match' => $previous[2].$parts['match'], 'after' => $parts['after']];
        }

        return $parts;
    }
}
