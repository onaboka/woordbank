<?php

namespace App\Models;

use App\Enums\Language;
use Database\Factories\WordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['language', 'word', 'translation', 'description', 'article', 'plural'])]
class Word extends Model
{
    /** @use HasFactory<WordFactory> */
    use HasFactory;

    public const MAX_SENTENCES = 20;

    protected $attributes = ['box' => 1];

    protected function casts(): array
    {
        return [
            'language' => Language::class,
            'due_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sentences(): HasMany
    {
        return $this->hasMany(Sentence::class)->orderBy('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'word_tag')->orderBy('name');
    }

    /** The same word in the same language, ignoring upper and lower case. */
    public function scopeSameAs(Builder $query, string $language, string $word): void
    {
        $query->where('language', $language)->whereRaw('lower(word) = lower(?)', [$word]);
    }
}
