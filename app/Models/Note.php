<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['body', 'language'])]
class Note extends Model
{
    protected $attributes = ['language' => null];

    protected function casts(): array
    {
        return ['language' => Language::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
