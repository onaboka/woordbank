<?php

namespace App\Services\Practice;

use App\Enums\TaskType;
use App\Enums\Verdict;
use App\Models\PracticeRound;
use App\Models\PracticeTask;
use Illuminate\Support\Collection;

class RoundResults
{
    /** @return array<string, mixed> */
    public function for(PracticeRound $round): array
    {
        $tasks = $round->tasks()->get();

        // One word can be in two tasks. One mistake is enough to repeat it.
        [$repeat, $known] = $tasks
            ->groupBy(fn (PracticeTask $task) => $task->word_id ?? "removed-{$task->solution['word']}")
            ->map(fn (Collection $group) => $group->first(fn (PracticeTask $task) => $task->verdict !== Verdict::Correct) ?? $group->first())
            ->values()
            ->partition(fn (PracticeTask $task) => $task->verdict !== Verdict::Correct);

        return [
            'round' => $round->only('type', 'language'),
            'answers' => $tasks->map(fn (PracticeTask $task) => $task->verdict === Verdict::Correct)->all(),
            'repeat' => $repeat->map(fn (PracticeTask $task) => [...$this->word($task), 'note' => $this->note($task)])->values(),
            'known' => $known->map(fn (PracticeTask $task) => $this->word($task))->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function word(PracticeTask $task): array
    {
        return [
            'id' => $task->word_id,
            'language' => $task->prompt['language'],
            'word' => $task->solution['word'],
            'translation' => $task->solution['translation'],
        ];
    }

    private function note(PracticeTask $task): string
    {
        $first = $task->attempts[0];

        return match (true) {
            $first['answer'] === null => 'You looked at the answer.',
            $task->type === TaskType::Article => "It is “{$first['corrected']}”.",
            $task->type === TaskType::Gap => "You chose “{$first['answer']}”. {$first['explanation']}",
            is_string($first['answer']) => "You wrote “{$first['answer']}”. {$first['explanation']}",
            default => $first['explanation'],
        };
    }
}
