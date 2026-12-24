<?php

namespace App\Services\Practice;

use App\Enums\Language;
use App\Enums\TaskType;
use App\Enums\Verdict;
use App\Models\PracticeTask;
use App\Models\User;
use App\Services\Ai\Ai;
use App\Services\Ai\AiUnavailable;
use Illuminate\Support\Str;

/** Checks one answer. Plain code where possible, AI only where a person would have to judge. */
class AnswerChecker
{
    public function __construct(private readonly Ai $ai) {}

    /**
     * @param  string|list<string>  $answer
     * @return array{verdict: string, explanation: string, corrected: string}
     *
     * @throws AiUnavailable
     */
    public function check(User $user, PracticeTask $task, string|array $answer): array
    {
        $solution = $task->solution;
        $language = Language::from($task->prompt['language']);

        return match ($task->type) {
            TaskType::Translate => $this->translate($user, $language, $solution, $answer),
            TaskType::Build => $this->build($user, $language, $solution, $answer),
            TaskType::Question => $this->ai->checkQuestion($user, $language, $solution['sentence'], $solution['marked'], $answer),
            TaskType::Gap => $this->gap($solution, $answer),
            TaskType::Article => $this->article($solution, $answer),
        };
    }

    private function translate(User $user, Language $language, array $solution, string $answer): array
    {
        $stored = $this->meanings($solution['translation']);
        $given = $this->meanings($answer);

        if ($given && ! array_diff($given, $stored)) {
            return $this->result(Verdict::Correct, $solution['description'] ?: 'This is the translation on your card.', $solution['translation']);
        }

        return $this->ai->checkTranslation($user, $language, $solution['word'], $solution['translation'], $solution['sentence'], $answer);
    }

    /**
     * "Встреча, запись" has two meanings. Case, extra spaces and ё or е do not matter.
     *
     * @return list<string>
     */
    private function meanings(string $text): array
    {
        $text = str_replace('ё', 'е', Str::lower($text));
        $parts = array_map(fn (string $part) => trim(Str::squish($part), ' .!?'), preg_split('/[,;\/]/u', $text) ?: []);

        return array_values(array_filter($parts, fn (string $part) => $part !== ''));
    }

    /** @param list<string> $answer */
    private function build(User $user, Language $language, array $solution, array $answer): array
    {
        $given = implode(' ', $answer);

        if (Str::lower($given) === Str::lower(implode(' ', $solution['tokens']))) {
            return $this->result(Verdict::Correct, 'All words are in the right place.', $solution['sentence']);
        }

        return $this->ai->checkSentence($user, $language, $solution['sentence'], $given);
    }

    private function gap(array $solution, string $answer): array
    {
        $meaning = "“{$solution['answer']}” ({$solution['translation']})";
        $description = $solution['description'] ? " {$solution['description']}" : '';

        return $answer === $solution['answer']
            ? $this->result(Verdict::Correct, "{$meaning}.{$description}", $solution['answer'])
            : $this->result(Verdict::Wrong, "The missing word is {$meaning}.{$description}", $solution['answer']);
    }

    private function article(array $solution, string $answer): array
    {
        return $this->result(
            $answer === $solution['article'] ? Verdict::Correct : Verdict::Wrong,
            $solution['plural']
                ? "With more than one, the article is always “de”: de {$solution['plural']}."
                : 'Learn the article together with the word.',
            "{$solution['article']} {$solution['word']}",
        );
    }

    private function result(Verdict $verdict, string $explanation, string $corrected): array
    {
        return ['verdict' => $verdict->value, 'explanation' => $explanation, 'corrected' => $corrected];
    }
}
