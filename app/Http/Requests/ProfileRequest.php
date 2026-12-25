<?php

namespace App\Http\Requests;

use App\Enums\NativeLanguage;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $emailChanged = $this->input('email') !== $this->user()->email;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user())],
            'birth_date' => ['present', 'nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'native_language' => ['present', 'nullable', Rule::enum(NativeLanguage::class)],
            // The email is used to log in and to reset the password.
            'current_password' => $emailChanged ? ['required', 'string', 'current_password'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Write your name.',
            'email.unique' => 'There is already an account with this email.',
            'birth_date.*' => 'Write a real date in the past.',
            'current_password.required' => 'Write your password to change the email.',
            'current_password.current_password' => 'This password is not correct.',
        ];
    }
}
