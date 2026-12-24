<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['text', 'translation'])]
class Sentence extends Model
{
    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
