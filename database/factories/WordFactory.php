<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Word;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Word> */
class WordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'language' => 'en',
            'word' => fake()->unique()->lexify('word??????'),
            'translation' => 'перевод',
            'due_at' => now(),
        ];
    }

    public function dutch(string $article, string $word, ?string $plural = null): static
    {
        return $this->state(['language' => 'nl', 'word' => $word, 'article' => $article, 'plural' => $plural]);
    }

    public function withSentence(string $text, ?string $translation = null): static
    {
        return $this->afterCreating(fn (Word $word) => $word->sentences()->create(['text' => $text, 'translation' => $translation]));
    }
}
