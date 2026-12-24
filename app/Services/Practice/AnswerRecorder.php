<?php

namespace App\Services\Practice;

use App\Enums\Verdict;
use App\Models\PracticeRound;
use App\Models\PracticeTask;
use App\Models\Word;
use Illuminate\Support\Facades\DB;

/** Saves every answer. Only the first one counts for the score and the repetition. */
class AnswerRecorder
{
    public function __construct(private readonly Leitner $leitner) {}

    /**
     * @param  string|list<string>|null  $answer  null = the user asked to see the answer
     * @param  array{verdict: string, explanation: string, corrected: string}  $result
     */
    public function record(PracticeTask $task, string|array|null $answer, array $result): void
    {
        DB::transaction(function () use ($task, $answer, $result): void {
            // Two answers at the same moment must not count two times.
            $round = PracticeRound::whereKey($task->practice_round_id)->lockForUpdate()->firstOrFail();
            $task->refresh();

            $isFirst = $task->verdict === null;
            $verdict = Verdict::from($result['verdict']);

            $task->forceFill([
                'attempts' => [...$task->attempts, ['answer' => $answer, ...$result, 'at' => now()->toIso8601String()]],
                'verdict' => $isFirst ? $verdict : $task->verdict,
                'answered_at' => $isFirst ? now() : $task->answered_at,
            ])->save();

            if ($isFirst) {
                $this->repeat($round, $task, $verdict);

                if ($round->tasks()->whereNull('verdict')->doesntExist()) {
                    $round->forceFill(['finished_at' => now()])->save();
                }
            }
        });
    }

    private function repeat(PracticeRound $round, PracticeTask $task, Verdict $verdict): void
    {
        $word = $task->word_id ? Word::whereKey($task->word_id)->lockForUpdate()->first() : null;

        if ($word === null) {
            return;
        }

        // A word can be in one round two times. It moves up only once, and never after a mistake.
        $seen = $round->tasks()->where('word_id', $word->id)->whereNotNull('verdict')->whereKeyNot($task->id)->exists();

        if (! $seen || $verdict !== Verdict::Correct) {
            $this->leitner->record($word, $verdict);
        }
    }
}
