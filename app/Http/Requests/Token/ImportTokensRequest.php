<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Rules\ValidTokenValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportTokensRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tokens' => ['required', 'array', 'list', 'max:500'],
            // "*" means: check this for every item in the list
            'tokens.*.name' => [
                'required', 'string', 'max:100',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', // kebab-case
                'distinct', // not twice in the same import
                Rule::unique('tokens', 'name')->where('design_system_id', $this->route('system')->id),
            ],
            'tokens.*.type' => ['required', Rule::enum(TokenType::class)],
            'tokens.*.value' => ['bail', 'required', 'string', 'max:255', new ValidTokenValue],
            'tokens.*.group' => ['nullable', 'string', 'max:100'],
            'tokens.*.description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['tokens.*.name.regex' => 'The name must be kebab-case, like primary-500.'];
    }
}
