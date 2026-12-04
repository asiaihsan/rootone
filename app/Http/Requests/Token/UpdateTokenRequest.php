<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Rules\ValidTokenValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTokenRequest extends FormRequest
{
    // Fill in the current type and value if they were not sent. This way they are
    // always checked together: you can't turn "#FFF" into a spacing token.
    protected function prepareForValidation(): void
    {
        $token = $this->route('token');

        $this->mergeIfMissing(['type' => $token->type->value, 'value' => $token->value]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes', 'required', 'string', 'max:100',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', // kebab-case
                Rule::unique('tokens')
                    ->where('design_system_id', $this->route('system')->id)
                    ->ignore($this->route('token')), // a token may keep its own name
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
