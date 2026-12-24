<?php

namespace App\Http\Requests;

use App\Enums\Language;
use App\Enums\TaskType;
use App\Models\Word;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartPracticeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(TaskType::class)],
            'language' => ['nullable', Rule::enum(Language::class)],
            'word' => ['nullable', 'integer', Rule::exists('words', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    public function word(): ?Word
    {
        return $this->filled('word') ? $this->user()->words()->findOrFail($this->integer('word')) : null;
    }
}
