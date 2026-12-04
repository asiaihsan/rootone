<?php

namespace App\Http\Requests\DesignSystem;

use Illuminate\Foundation\Http\FormRequest;

class StoreDesignSystemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['sometimes', 'boolean'],
            'figma_file_key' => ['nullable', 'string', 'alpha_num:ascii', 'max:255'],
            'figma_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
