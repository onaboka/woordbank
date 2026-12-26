<?php

namespace App\Services\Ai;

use App\Enums\Language;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Everything the app asks an AI. Adds the rate limit, the validation and one
 * retry, so a driver only has to send a request.
 */
class Ai
{
    private const TEXT = ['type' => 'string'];

    private const ARTICLE = ['type' => 'string', 'enum' => ['de', 'het', '']];

    public function __construct(private readonly AiDriver $driver) {}

    /** @return array{translation: string, description: string, article: string, plural: string, sentence: string, sentence_translation: string} */
    public function suggestWord(User $user, Language $language, string $word): array
    {
        $answer = $this->ask($user, new AiRequest(
            task: 'word',
            instructions: <<<'TEXT'
                Fill in a vocabulary card for a Russian speaker who learns the word in "word" ("language" is its language).
                - translation: the most common Russian translations, at most three, separated by commas.
                - description: one short sentence in simple English (level A2) that explains the word.
                - article: "de" or "het", only if it is a Dutch noun. Otherwise an empty string.
                - plural: the plural form, only if it is a noun with a plural. Otherwise an empty string.
                - sentence: one natural, short example sentence in the language of the word that uses this exact word.
                - sentence_translation: the Russian translation of that sentence.
                TEXT,
            input: ['language' => $language->label(), 'word' => $word],
            schema: $this->object([
                'translation' => self::TEXT, 'description' => self::TEXT, 'article' => self::ARTICLE,
                'plural' => self::TEXT, 'sentence' => self::TEXT, 'sentence_translation' => self::TEXT,
            ]),
            rules: [
                ...$this->cardRules(''),
                'sentence' => ['present', 'string', 'max:500'],
                'sentence_translation' => ['present', 'string', 'max:500'],
            ],
        ));

        return $language === Language::Dutch ? $answer : [...$answer, 'article' => ''];
    }

    /**
     * @param  list<array{text: string, sentence: string}>  $picks
     * @return list<array{language: string, word: string, translation: string, description: string, article: string, plural: string}>
     */
    public function suggestPicks(User $user, array $picks): array
    {
        $fields = [
            'index' => ['type' => 'integer'], 'language' => ['type' => 'string', 'enum' => ['en', 'nl']], 'word' => self::TEXT,
            'translation' => self::TEXT, 'description' => self::TEXT, 'article' => self::ARTICLE, 'plural' => self::TEXT,
        ];

        $answer = $this->ask($user, new AiRequest(
            task: 'picks',
            instructions: <<<'TEXT'
                A Russian speaker picked words and phrases from sentences. Make a vocabulary card for every item in "picks".
                Return one card for each pick, with the same "index".
                When "text" has several words, it is one phrase: translate the whole phrase, not its words one by one.
                - language: "en" for English or "nl" for Dutch, judged by the sentence.
                - word: the dictionary form: infinitive for verbs (without "to"), singular for nouns (without an article).
                  For a phrase: the whole phrase as it is in "text", without a capital letter at the start (except names and "I").
                  Only an article with a noun, like "de trein", is a normal noun.
                - translation: the Russian translation that fits this sentence, at most three, separated by commas.
                - description: one short sentence in simple English (level A2) that explains the word or phrase.
                - article: "de" or "het", only if it is a Dutch noun. Otherwise, and for a phrase, an empty string.
                - plural: the plural form, only if it is a noun with a plural. Otherwise, and for a phrase, an empty string.
                TEXT,
            input: ['picks' => array_map(fn (array $pick, int $index) => ['index' => $index, ...$pick], $picks, array_keys($picks))],
            schema: $this->object(['cards' => ['type' => 'array', 'items' => $this->object($fields)]]),
            rules: [
                'cards' => ['required', 'array', 'size:'.count($picks)],
                'cards.*.index' => ['required', 'integer', 'distinct', 'between:0,'.(count($picks) - 1)],
                'cards.*.language' => ['required', 'in:en,nl'],
                'cards.*.word' => ['required', 'string', 'max:100'],
                ...$this->cardRules('cards.*.'),
            ],
        ));

        return collect($answer['cards'])->sortBy('index')->values()
            ->map(fn (array $card, int $index): array => $this->pickedCard($card, $picks[$index]['text']))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, string>
     */
    private function pickedCard(array $card, string $picked): array
    {
        unset($card['index']);

        // The user picked a phrase, so the card must not lose a part of it.
        $isNoun = preg_match('/^(de|het|een|the|an?)\s+\S+$/iu', $picked) === 1;
        if (str_contains($picked, ' ') && ! str_contains($card['word'], ' ') && ! $isNoun) {
            $card['word'] = Str::lcfirst($picked);
        }

        $isPhrase = str_contains($card['word'], ' ');

        return [
            ...$card,
            'article' => $card['language'] === 'nl' && ! $isPhrase ? $card['article'] : '',
            'plural' => $isPhrase ? '' : $card['plural'],
        ];
    }

    /** @return array{verdict: string, explanation: string, corrected: string} */
    public function checkTranslation(User $user, Language $language, string $word, string $stored, ?string $sentence, string $answer): array
    {
        return $this->check($user, 'translation', <<<'TEXT'
            The student translated "word" into Russian. "stored_translation" is the translation on the student's own card.
            Judge "student_answer":
            - correct: a good Russian translation of the word. Synonyms and small typing mistakes are fine.
            - almost: close, but too general, too narrow or the wrong form.
            - wrong: another meaning, or not Russian.
            corrected: the best Russian translation of the word.
            TEXT, [
            'language' => $language->label(), 'word' => $word, 'stored_translation' => $stored,
            'example_sentence' => (string) $sentence, 'student_answer' => $answer,
        ]);
    }

    /** @return array{verdict: string, explanation: string, corrected: string} */
    public function checkSentence(User $user, Language $language, string $sentence, string $answer): array
    {
        return $this->check($user, 'sentence', <<<'TEXT'
            The student had to put mixed words in the right order. "original_sentence" is one correct order.
            Judge the word order of "student_answer". Ignore capital letters and punctuation.
            - correct: another order that is also natural and grammatical, with the same meaning.
            - almost: understandable, with one small word order mistake.
            - wrong: any other order.
            Name the grammar rule in the explanation, for example the place of the verb in Dutch.
            corrected: a correct sentence. Use the student's order if it is correct.
            TEXT, ['language' => $language->label(), 'original_sentence' => $sentence, 'student_answer' => $answer]);
    }

    /** @return array{verdict: string, explanation: string, corrected: string} */
    public function checkQuestion(User $user, Language $language, string $sentence, string $marked, string $answer): array
    {
        return $this->check($user, 'question', <<<'TEXT'
            The student read "sentence" and wrote a question about the words in "marked_words", in the same language.
            The marked words must be the answer to the question.
            - correct: a grammatical question about the marked words. A shorter question is fine. Ignore capital letters.
            - almost: the right question with one small mistake in spelling or grammar.
            - wrong: bad word order, a missing helping verb, another topic, another language or not a question.
            corrected: a good question about the marked words.
            TEXT, ['language' => $language->label(), 'sentence' => $sentence, 'marked_words' => $marked, 'student_answer' => $answer]);
    }

    /**
     * @param  array<string, string>  $input
     * @return array{verdict: string, explanation: string, corrected: string}
     */
    private function check(User $user, string $task, string $instructions, array $input): array
    {
        return $this->ask($user, new AiRequest(
            task: $task,
            instructions: $instructions."\nexplanation: one or two short sentences in simple English (level A2), written to the student as \"you\".",
            input: $input,
            schema: $this->object([
                'verdict' => ['type' => 'string', 'enum' => ['correct', 'almost', 'wrong']],
                'explanation' => self::TEXT,
                'corrected' => self::TEXT,
            ]),
            rules: [
                'verdict' => ['required', 'in:correct,almost,wrong'],
                'explanation' => ['required', 'string', 'max:1000'],
                'corrected' => ['required', 'string', 'max:500'],
            ],
        ));
    }

    /** @return array<string, mixed> */
    private function ask(User $user, AiRequest $request): array
    {
        $key = "ai:{$user->id}";

        if (! RateLimiter::attempt($key, config('services.ai.requests_per_minute'), fn () => true)) {
            throw new AiUnavailable('You used AI many times in one minute. Wait '.RateLimiter::availableIn($key).' seconds and try again.', 429);
        }

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $validator = Validator::make($this->driver->answer($request), $request->rules);

                if ($validator->fails()) {
                    throw new AiException('The answer does not match the schema: '.implode(', ', $validator->errors()->keys()));
                }

                return $validator->validated();
            } catch (AiException $exception) {
                Log::warning('AI request failed', ['task' => $request->task, 'attempt' => $attempt, 'reason' => $exception->getMessage()]);

                if (! $exception->canRetry) {
                    break;
                }
            }
        }

        throw new AiUnavailable('AI is not available now. Your text is still here. Try again in a moment.');
    }

    /** @return array<string, list<string>> */
    private function cardRules(string $prefix): array
    {
        return [
            $prefix.'translation' => ['required', 'string', 'max:255'],
            $prefix.'description' => ['required', 'string', 'max:1000'],
            $prefix.'article' => ['present', 'string', 'in:de,het,'],
            $prefix.'plural' => ['present', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }
}
