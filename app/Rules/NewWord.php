<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The user does not have this word in this language yet. */
class NewWord implements ValidationRule
{
    public function __construct(private User $user, private string $language, private ?int $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = $this->user->words()
            ->sameAs($this->language, (string) $value)
            ->when($this->except, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();

        if ($exists) {
            $fail('This word is already in your vocabulary.');
        }
    }
}
