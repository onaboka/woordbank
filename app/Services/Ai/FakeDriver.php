<?php

namespace App\Services\Ai;

use Illuminate\Support\Str;

/** Predictable answers without a key or a network. Used for the demo and in all tests. */
class FakeDriver implements AiDriver
{
    /** word => language, translation, description, article, plural, sentence, sentence translation */
    private const DICTIONARY = [
        'huren' => ['nl', 'снимать, арендовать', 'To pay money to use a house, a car or a room.', '', '', 'Wij huren een appartement in Utrecht.', 'Мы снимаем квартиру в Утрехте.'],
        'rent' => ['en', 'снимать, арендовать', 'To pay money to use a house, a car or a room.', '', '', 'We rent an apartment in Utrecht.', 'Мы снимаем квартиру в Утрехте.'],
        'sleutel' => ['nl', 'ключ', 'A metal object that opens a lock.', 'de', 'sleutels', 'Ik ben mijn sleutel kwijt.', 'Я потерял свой ключ.'],
        'key' => ['en', 'ключ', 'A metal object that opens a lock.', '', 'keys', 'I have lost my key.', 'Я потерял свой ключ.'],
        'trein' => ['nl', 'поезд', 'A long vehicle that moves on rails.', 'de', 'treinen', 'De trein heeft vertraging.', 'Поезд опаздывает.'],
        'vertraging' => ['nl', 'задержка, опоздание', 'When something happens later than planned.', 'de', 'vertragingen', 'De trein heeft vertraging.', 'Поезд опаздывает.'],
        'kwijt' => ['nl', 'потерянный', 'Lost: you cannot find it.', '', '', 'Ik ben mijn sleutel kwijt.', 'Я потерял свой ключ.'],
        'buurt' => ['nl', 'район', 'A part of a town where people live.', 'de', 'buurten', 'We zoeken een rustige buurt.', 'Мы ищем спокойный район.'],
        'rustig' => ['nl', 'спокойный', 'Quiet, without noise or stress.', '', '', 'Dit is een rustig dorp.', 'Это спокойная деревня.'],
        'zoeken' => ['nl', 'искать', 'To try to find something.', '', '', 'Wij zoeken een nieuw huis.', 'Мы ищем новый дом.'],
        'hebben' => ['nl', 'иметь', 'To own something or to have it with you.', '', '', 'Wij hebben een hond.', 'У нас есть собака.'],
        'boek' => ['nl', 'книга', 'Pages with a story or information.', 'het', 'boeken', 'Dit boek is erg spannend.', 'Эта книга очень увлекательная.'],
        'suddenly' => ['en', 'внезапно', 'Quickly, when you do not expect it.', '', '', 'She suddenly stopped talking.', 'Она внезапно замолчала.'],
        'stop' => ['en', 'останавливаться', 'To not do something any more.', '', '', 'The bus will stop here.', 'Автобус остановится здесь.'],
        'talk' => ['en', 'разговаривать', 'To speak with someone.', '', '', 'We talk every day.', 'Мы разговариваем каждый день.'],
        'lend' => ['en', 'одалживать, давать взаймы', 'To give something for a short time.', '', '', 'Can you lend me your umbrella?', 'Можешь одолжить мне зонт?'],
        'umbrella' => ['en', 'зонт', 'You hold it over your head when it rains.', '', 'umbrellas', 'Can you lend me your umbrella?', 'Можешь одолжить мне зонт?'],
        'heeft vertraging' => ['nl', 'опаздывает', 'It comes later than planned.', '', '', 'De trein heeft vertraging.', 'Поезд опаздывает.'],
        'rustige buurt' => ['nl', 'спокойный район', 'A part of a town without much noise.', '', '', 'We zoeken een rustige buurt.', 'Мы ищем спокойный район.'],
        'stopped talking' => ['en', 'замолчала, перестала говорить', 'Did not speak any more.', '', '', 'She suddenly stopped talking.', 'Она внезапно замолчала.'],
        'at the last moment' => ['en', 'в последний момент', 'Just before it is too late.', '', '', 'The meeting was cancelled at the last moment.', 'Встречу отменили в последний момент.'],
    ];

    /** Forms in the demo notes => dictionary form */
    private const FORMS = ['rustige' => 'rustig', 'heeft' => 'hebben', 'stopped' => 'stop', 'talking' => 'talk', 'vertragingen' => 'vertraging'];

    private const DUTCH_WORDS = ['de', 'het', 'een', 'ik', 'wij', 'we', 'je', 'jij', 'zij', 'is', 'van', 'mijn', 'niet', 'en', 'in', 'op', 'naar', 'dit', 'dat', 'voor'];

    private const ENGLISH_WORDS = ['the', 'a', 'an', 'i', 'you', 'she', 'he', 'they', 'is', 'of', 'my', 'your', 'not', 'and', 'in', 'on', 'to', 'this', 'that', 'was', 'can'];

    private const QUESTION_WORDS = ['what', 'who', 'where', 'when', 'why', 'how', 'which', 'whose', 'wat', 'wie', 'waar', 'wanneer', 'waarom', 'hoe', 'hoeveel', 'welk', 'welke'];

    private const HELPING_VERBS = ['do', 'does', 'did', 'is', 'are', 'was', 'were', 'has', 'have', 'had', 'can', 'could', 'will', 'would', 'should', 'must', 'am'];

    public function answer(AiRequest $request): array
    {
        $input = $request->input;

        return match ($request->task) {
            'word' => $this->word($input),
            'picks' => ['cards' => array_map($this->pick(...), $input['picks'])],
            'translation' => $this->translation($input),
            'sentence' => $this->sentence($input),
            'question' => $this->question($input),
            default => throw new AiException("Unknown task {$request->task}", canRetry: false),
        };
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function word(array $input): array
    {
        $entry = self::DICTIONARY[Str::lower($input['word'])] ?? null;

        if ($entry === null) {
            return [
                'translation' => 'демо-перевод',
                'description' => "Demo text about the word “{$input['word']}”.",
                'article' => '', 'plural' => '',
                'sentence' => $input['language'] === 'Dutch' ? "Dit is een zin met {$input['word']}." : "This is a sentence with {$input['word']}.",
                'sentence_translation' => 'Это демо-предложение.',
            ];
        }

        return array_combine(['translation', 'description', 'article', 'plural', 'sentence', 'sentence_translation'], array_slice($entry, 1));
    }

    /**
     * @param  array{index: int, text: string, sentence: string}  $pick
     * @return array<string, int|string>
     */
    private function pick(array $pick): array
    {
        $text = Str::lower($pick['text']);
        // "de trein" is the noun "trein".
        $noun = preg_replace('/^(de|het|een|the|an?) (?=\S+$)/u', '', $text);
        $text = isset(self::DICTIONARY[$noun]) ? $noun : $text;
        $word = self::FORMS[$text] ?? $text;
        [$language, $translation, $description, $article, $plural] = self::DICTIONARY[$word]
            ?? [$this->guessLanguage($pick['sentence']), 'демо-перевод', "Demo text about the word “{$word}”.", '', ''];

        return ['index' => $pick['index'], ...compact('language', 'word', 'translation', 'description', 'article', 'plural')];
    }

    private function guessLanguage(string $sentence): string
    {
        $words = $this->words($sentence);

        return count(array_intersect($words, self::DUTCH_WORDS)) >= count(array_intersect($words, self::ENGLISH_WORDS)) ? 'nl' : 'en';
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function translation(array $input): array
    {
        $best = $input['stored_translation'];

        if (Str::lower($input['word']) === 'vergadering' && Str::lower($input['student_answer']) === 'встреча') {
            return $this->verdict('almost', '“Встреча” can be any meeting, also with a friend. A “vergadering” is a work meeting with a plan.', $best);
        }

        similar_text(Str::lower($input['student_answer']), Str::lower($best), $percent);

        return $percent >= 60
            ? $this->verdict('almost', 'This is close to the translation on your card. Check the form of the word.', $best)
            : $this->verdict('wrong', "“{$input['word']}” has another meaning.", $best);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function sentence(array $input): array
    {
        $original = $input['original_sentence'];

        // The one other order that the demo knows: "Morgen heb ik ..." for "Ik heb morgen ...".
        $words = $this->words($original);
        $swapped = count($words) > 3 ? [$words[2], $words[1], $words[0], ...array_slice($words, 3)] : [];

        if ($input['language'] === 'Dutch' && $this->words($input['student_answer']) === $swapped) {
            return $this->verdict('correct', 'The verb is still in second place. That is the rule in a Dutch main sentence.', Str::ucfirst($input['student_answer']).'.');
        }

        return $this->verdict('wrong', $input['language'] === 'Dutch'
            ? 'In a Dutch main sentence the verb comes second. Look again at the order.'
            : 'In English the person comes first, then the verb. Look again at the order.', $original);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function question(array $input): array
    {
        $dutch = $input['language'] === 'Dutch';
        $corrected = $dutch ? 'Wat staat er in deze zin?' : 'What does this sentence say?';
        $words = $this->words($input['student_answer']);

        if (! array_intersect(array_slice($words, 0, 2), self::QUESTION_WORDS)) {
            return $this->verdict('wrong', 'Start with a question word, for example “'.($dutch ? 'wat' : 'what').'”.', $corrected);
        }

        if (! $dutch && ! array_intersect($words, self::HELPING_VERBS)) {
            return $this->verdict('wrong', 'You need a helping verb, for example “did” to ask about the past.', $corrected);
        }

        if (! str_ends_with(trim($input['student_answer']), '?')) {
            return $this->verdict('almost', 'Good question. Only the question mark is missing.', rtrim(trim($input['student_answer']), '.!').'?');
        }

        return $this->verdict('correct', 'Good question. The word order is right.', $input['student_answer']);
    }

    /** @return array<string, string> */
    private function verdict(string $verdict, string $explanation, string $corrected): array
    {
        return compact('verdict', 'explanation', 'corrected');
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}\'’-]+/u', Str::lower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
