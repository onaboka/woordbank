<?php

namespace App\Http\Requests;

use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class NoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $note = $this->route('note');

        return ! $note instanceof Note || (bool) Gate::authorize('update', $note);
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:10000']];
    }

    public function messages(): array
    {
        return ['body.required' => 'Write at least one sentence.'];
    }
}
