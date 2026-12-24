<?php

namespace App\Http\Requests;

use App\Enums\Language;
use App\Rules\NewWord;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PickedWordsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'words' => ['required', 'array', 'list', 'max:50'],
            'words.*.language' => ['required', Rule::enum(Language::class)],
            'words.*.word' => ['bail', 'required', 'string', 'max:100', $this->newWord(...)],
            'words.*.translation' => ['required', 'string', 'max:255'],
            'words.*.description' => ['nullable', 'string', 'max:1000'],
            'words.*.article' => ['nullable', Rule::in(['de', 'het'])],
            'words.*.plural' => ['nullable', 'string', 'max:100'],
            'words.*.sentence' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'words.*.word.required' => 'Write a word.',
            'words.*.translation.required' => 'Write a Russian translation.',
            'words.*.sentence.max' => 'This sentence is too long. Use at most 500 characters on one line.',
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function words(): Collection
    {
        return collect($this->validated('words'))->map(fn (array $word): array => [
            ...$word,
            'article' => $word['language'] === Language::Dutch->value ? $word['article'] ?? null : null,
            'sentences' => [['text' => $word['sentence'], 'translation' => null]],
        ]);
    }

    private function newWord(string $attribute, string $value, Closure $fail): void
    {
        $index = (int) explode('.', $attribute)[1];
        $language = $this->input("words.{$index}.language");
        $language = is_string($language) ? $language : '';

        $earlier = collect($this->input('words'))->take($index)->contains(fn ($word) => ($word['language'] ?? null) === $language
            && is_string($word['word'] ?? null) && Str::lower($word['word']) === Str::lower($value));

        if ($earlier) {
            $fail('You picked this word two times.');

            return;
        }

        (new NewWord($this->user(), $language))->validate($attribute, $value, $fail);
    }
}
