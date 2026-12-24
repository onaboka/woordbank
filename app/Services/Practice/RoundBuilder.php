<?php

namespace App\Services\Practice;

use App\Enums\Language;
use App\Enums\TaskType;
use App\Models\PracticeRound;
use App\Models\User;
use App\Models\Word;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Makes a round of up to five tasks from the user's own words. */
class RoundBuilder
{
    private const TASKS = 5;

    /** Enough words to choose from, also in a big vocabulary. */
    private const CANDIDATES = 200;

    public function __construct(private readonly TaskFactory $factory) {}

    /** @param ?TaskType $type null = mixed round */
    public function start(User $user, ?TaskType $type, ?Language $language, ?Word $only = null): PracticeRound
    {
        $words = $this->dueFirst($user, $language);
        $candidates = $only ? collect([$only->load('sentences')]) : $words;
        $tasks = $this->tasks($candidates, $words, $type ? [$type] : TaskType::cases());

        if (! $tasks) {
            throw ValidationException::withMessages(['practice' => $this->factory->whyNot($type, $language)]);
        }

        return DB::transaction(function () use ($user, $type, $language, $tasks): PracticeRound {
            $round = $user->practiceRounds()->create(compact('type', 'language'));
            $round->tasks()->createMany(array_map(
                fn (array $task, int $index) => [...$task, 'position' => $index + 1],
                $tasks,
                array_keys($tasks),
            ));

            return $round;
        });
    }

    /**
     * Due words first. Among them, words with a mistake last time come before the rest.
     *
     * @return Collection<int, Word>
     */
    private function dueFirst(User $user, ?Language $language): Collection
    {
        return $user->words()
            ->with('sentences')
            ->when($language, fn ($query) => $query->where('language', $language))
            ->orderByRaw('CASE WHEN due_at <= ? THEN 0 ELSE 1 END', [now()])
            ->orderByRaw("CASE WHEN last_verdict IN ('wrong', 'almost') THEN 0 ELSE 1 END")
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit(self::CANDIDATES)
            ->get();
    }

    /**
     * @param  Collection<int, Word>  $candidates
     * @param  Collection<int, Word>  $pool
     * @param  list<TaskType>  $types
     * @return list<array<string, mixed>>
     */
    private function tasks(Collection $candidates, Collection $pool, array $types): array
    {
        $tasks = [];
        $usedWords = [];

        // First every task gets another word. If there are too few words, a mixed
        // round may use a word again in another task type.
        foreach ([false, true] as $reuse) {
            do {
                $added = false;

                foreach (collect($types)->shuffle() as $type) {
                    if (count($tasks) === self::TASKS) {
                        break 3;
                    }

                    foreach ($candidates as $word) {
                        $key = "{$word->id}-{$type->value}";

                        if (isset($tasks[$key]) || (! $reuse && isset($usedWords[$word->id]))) {
                            continue;
                        }

                        if ($task = $this->factory->make($type, $word, $pool)) {
                            $tasks[$key] = $task;
                            $usedWords[$word->id] = $added = true;
                            break;
                        }
                    }
                }
            } while ($added);
        }

        $order = array_flip(array_column(TaskType::cases(), 'value'));

        return collect($tasks)->values()->sortBy(fn (array $task) => $order[$task['type']->value])->values()->all();
    }
}
