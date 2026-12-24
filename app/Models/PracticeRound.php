<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\TaskType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'language'])]
class PracticeRound extends Model
{
    protected function casts(): array
    {
        return ['type' => TaskType::class, 'language' => Language::class, 'finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(PracticeTask::class)->orderBy('position');
    }
}
