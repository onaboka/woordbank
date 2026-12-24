<?php

namespace App\Http\Requests;

use App\Enums\Language;
use Illuminate\Foundation\Http\FormRequest;

/** Reads the vocabulary filters from the URL. Unknown values fall back to the defaults. */
class VocabularyRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    /** @return array{q: string, language: ?string, tag: ?int, sort: string} */
    public function filters(): array
    {
        $text = fn (string $key): string => is_string($this->query($key)) ? $this->query($key) : '';

        return [
            'q' => mb_substr(trim($text('q')), 0, 100),
            'language' => Language::tryFrom($text('language'))?->value,
            'tag' => ctype_digit($text('tag')) && strlen($text('tag')) < 18 ? (int) $text('tag') : null,
            'sort' => in_array($text('sort'), ['za', 'new'], true) ? $text('sort') : 'az',
        ];
    }
}
