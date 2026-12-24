<?php

namespace App\Services\Practice;

use App\Enums\Verdict;
use App\Models\Word;

/**
 * Simple repetition with boxes 1 to 5. A higher box means a longer pause.
 * Correct moves up, wrong goes back to box 1, almost stays in its box.
 */
class Leitner
{
    private const PAUSE_IN_DAYS = [1 => 0, 2 => 1, 3 => 3, 4 => 7, 5 => 14];

    public function record(Word $word, Verdict $verdict): void
    {
        $box = match ($verdict) {
            Verdict::Correct => min(5, $word->box + 1),
            Verdict::Almost => $word->box,
            Verdict::Wrong => 1,
        };

        $word->forceFill([
            'box' => $box,
            // After a mistake the word is due at once: it comes back in the next round.
            'due_at' => $verdict === Verdict::Correct ? now()->addDays(self::PAUSE_IN_DAYS[$box]) : now(),
            'last_verdict' => $verdict->value,
        ])->save();
    }
}
