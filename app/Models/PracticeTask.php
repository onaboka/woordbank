<?php

namespace App\Models;

use App\Enums\TaskType;
use App\Enums\Verdict;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['word_id', 'position', 'type', 'prompt', 'solution'])]
#[Hidden(['solution'])]
class PracticeTask extends Model
{
    protected $attributes = ['attempts' => '[]'];

    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'verdict' => Verdict::class,
            'prompt' => 'array',
            'solution' => 'array',
            'attempts' => 'array',
            'answered_at' => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(PracticeRound::class, 'practice_round_id');
    }

    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
