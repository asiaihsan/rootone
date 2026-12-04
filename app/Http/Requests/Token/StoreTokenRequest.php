<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Rules\ValidTokenValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTokenRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', // kebab-case
                Rule::unique('tokens')->where('design_system_id', $this->route('system')->id),
            ],
            'type' => ['required', Rule::enum(TokenType::class)],
            'value' => ['bail', 'required', 'string', 'max:255', new ValidTokenValue],
            'group' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['name.regex' => 'The name must be kebab-case, like primary-500.'];
    }
}
