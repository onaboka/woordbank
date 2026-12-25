<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhotoRequest extends FormRequest
{
    public function rules(): array
    {
        return ['photo' => ['required', 'file', 'mimes:jpg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000']];
    }

    public function messages(): array
    {
        return ['photo.*' => 'Choose a JPG, PNG or WebP photo, not larger than 2 MB.'];
    }
}
