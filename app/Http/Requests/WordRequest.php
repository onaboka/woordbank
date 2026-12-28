<?php

namespace App\Http\Requests;

use App\Enums\Language;
use App\Models\Word;
use App\Rules\NewWord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Used for adding and for editing a word. */
class WordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $word = $this->route('word');

        return ! $word instanceof Word || (bool) Gate::authorize('update', $word);
    }

    protected function prepareForValidation(): void
    {
        // Sentence rows the user left empty are not an error.
        $sentences = collect($this->input('sentences', []))
            ->filter(fn ($row) => ! is_array($row) || filled($row['text'] ?? null) || filled($row['translation'] ?? null));

        $this->merge([
            'sentences' => $sentences->values()->all(),
            'article' => $this->input('language') === Language::Dutch->value ? $this->input('article') : null,
        ]);
    }

    public function rules(): array
    {
        $word = $this->route('word');
        $language = is_string($this->input('language')) ? $this->input('language') : '';

        return [
            'language' => ['required', Rule::enum(Language::class)],
            'word' => ['bail', 'required', 'string', 'max:100', new NewWord($this->user(), $language, $word?->id)],
            'translation' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'article' => ['nullable', Rule::in(['de', 'het'])],
            'plural' => ['nullable', 'string', 'max:100'],
            'sentences' => ['array', 'max:'.Word::MAX_SENTENCES],
            'sentences.*.text' => ['required', 'string', 'max:500'],
            'sentences.*.translation' => ['nullable', 'string', 'max:500'],
            'tags' => ['array', 'max:20'],
            'tags.*' => ['integer', Rule::exists('tags', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'word.required' => 'Write a word.',
            'translation.required' => 'Write a Russian translation.',
            'sentences.*.text.required' => 'Write the sentence for this translation.',
        ];
    }
}
