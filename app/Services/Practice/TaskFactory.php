<?php

namespace App\Services\Practice;

use App\Enums\Language;
use App\Enums\TaskType;
use App\Models\Sentence;
use App\Models\Word;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Makes one task from one word, or null when the word lacks the data for it.
 * "prompt" goes to the browser. "solution" stays on the server.
 */
class TaskFactory
{
    private const MAX_BUILD_WORDS = 15;

    /**
     * @param  Collection<int, Word>  $pool  the user's words, for wrong options
     * @return array{type: TaskType, word_id: int, prompt: array<string, mixed>, solution: array<string, mixed>}|null
     */
    public function make(TaskType $type, Word $word, Collection $pool): ?array
    {
        $parts = match ($type) {
            TaskType::Translate => $this->translate($word),
            TaskType::Build => $this->build($word),
            TaskType::Question => $this->question($word),
            TaskType::Gap => $this->gap($word, $pool),
            TaskType::Article => $this->article($word),
        };

        return $parts === null ? null : [
            'type' => $type,
            'word_id' => $word->id,
            'prompt' => ['language' => $word->language->value, ...$parts['prompt']],
            'solution' => [...$word->only('word', 'translation', 'description'), ...$parts['solution']],
        ];
    }

    private function translate(Word $word): array
    {
        $sentence = $this->sentences($word)->first()?->text;

        return [
            'prompt' => ['word' => $word->word, 'sentence' => $sentence],
            'solution' => ['sentence' => $sentence],
        ];
    }

    private function build(Word $word): ?array
    {
        foreach ($this->sentences($word) as $sentence) {
            $tokens = SentenceText::tokens($sentence->text);

            if (count($tokens) < 3 || count($tokens) > self::MAX_BUILD_WORDS || count(array_unique($tokens)) < 2) {
                continue;
            }

            do {
                $mixed = collect($tokens)->shuffle()->all();
            } while ($mixed === $tokens);

            return [
                'prompt' => ['tokens' => $mixed, 'translation' => $sentence->translation],
                'solution' => ['sentence' => $sentence->text, 'tokens' => $tokens],
            ];
        }

        return null;
    }

    private function question(Word $word): ?array
    {
        foreach ($this->sentences($word) as $sentence) {
            if ($parts = SentenceText::mark($sentence->text, $word->word, $word->plural)) {
                return [
                    'prompt' => ['before' => $parts['before'], 'marked' => $parts['match'], 'after' => $parts['after']],
                    'solution' => ['sentence' => $sentence->text, 'marked' => $parts['match']],
                ];
            }
        }

        return null;
    }

    private function gap(Word $word, Collection $pool): ?array
    {
        foreach ($this->sentences($word) as $sentence) {
            $parts = SentenceText::find($sentence->text, [$word->word, $word->plural]);

            // The word must be there one time, or the rest of the sentence shows the answer.
            if ($parts === null || SentenceText::find($parts['after'], [$word->word, $word->plural])) {
                continue;
            }

            $answer = trim($parts['before']) === '' && ! preg_match('/^\p{Lu}/u', $word->word) ? Str::lcfirst($parts['match']) : $parts['match'];
            $wrong = $pool
                ->filter(fn (Word $other) => $other->id !== $word->id
                    && $other->language === $word->language
                    && Str::lower($other->word) !== Str::lower($answer)
                    && Str::lower($other->translation) !== Str::lower($word->translation))
                ->shuffle()
                ->sortByDesc(fn (Word $other) => ($other->article === null) === ($word->article === null))
                ->take(3)
                ->pluck('word');

            if ($wrong->count() < 3) {
                return null;
            }

            return [
                'prompt' => ['before' => $parts['before'], 'after' => $parts['after'], 'options' => $wrong->push($answer)->shuffle()->values()->all()],
                'solution' => ['sentence' => $sentence->text, 'answer' => $answer],
            ];
        }

        return null;
    }

    private function article(Word $word): ?array
    {
        if ($word->language !== Language::Dutch || $word->article === null) {
            return null;
        }

        return [
            'prompt' => ['word' => $word->word, 'translation' => $word->translation],
            'solution' => $word->only('article', 'plural'),
        ];
    }

    /** @return Collection<int, Sentence> */
    private function sentences(Word $word): Collection
    {
        return $word->sentences->shuffle();
    }

    /** Tells the user what to add when a task type is not possible at all. */
    public function whyNot(?TaskType $type, ?Language $language): string
    {
        $words = $language ? "{$language->label()} words" : 'words';

        return match ($type) {
            null, TaskType::Translate => "You have no {$words} yet. Add a word first.",
            TaskType::Build => "“Build the sentence” needs a saved sentence with 3 to 15 words. Add one to your {$words}.",
            TaskType::Question => "“Write the question” needs a saved sentence with 3 words or more that is not a question. Add one to your {$words}.",
            TaskType::Gap => "“Fill the gap” needs at least 4 {$words} in one language, and a sentence that has the word in it.",
            TaskType::Article => $language === Language::English
                ? '“De or het” works only with Dutch words. Choose Dutch or Both.'
                : '“De or het” needs a Dutch noun with its article. Add “de” or “het” to a word.',
        };
    }
}
