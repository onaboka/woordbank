<?php

namespace App\Http\Requests;

use App\Enums\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class PickedWordsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'words' => ['required', 'array', 'list', 'max:50'],
            'words.*.language' => ['required', Rule::enum(Language::class)],
            'words.*.word' => ['required', 'string', 'max:100'],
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
}
