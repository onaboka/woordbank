<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tag = $this->route('tag');

        return ! $tag instanceof Tag || (bool) Gate::authorize('update', $tag);
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:40', function (string $attribute, string $value, Closure $fail): void {
                $exists = $this->user()->tags()
                    ->whereRaw('lower(name) = lower(?)', [$value])
                    ->when($this->route('tag'), fn ($query, Tag $tag) => $query->whereKeyNot($tag->id))
                    ->exists();

                if ($exists) {
                    $fail('You already have this tag.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return ['name.required' => 'Write a name for the tag.'];
    }
}
