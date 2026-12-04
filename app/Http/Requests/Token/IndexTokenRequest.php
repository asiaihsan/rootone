<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Checks the part of the URL after the "?".
class IndexTokenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.type' => ['nullable', Rule::enum(TokenType::class)],
            'filter.group' => ['nullable', 'string'],
            'search' => ['nullable', 'string'],
            'sort' => ['nullable', Rule::in(['name', '-name', 'created_at', '-created_at'])],
        ];
    }
}
