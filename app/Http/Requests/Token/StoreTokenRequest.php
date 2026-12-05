<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Rules\ValidTokenValue;
use App\Services\AliasResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'dark_value' => ['nullable', 'string', 'max:255', new ValidTokenValue], // checked like value
            'group' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Runs after the rules above: checks an alias like "{primary-500}".
    public function after(AliasResolver $aliases): array
    {
        return [function (Validator $validator) use ($aliases) {
            if ($validator->errors()->hasAny(['type', 'value'])) {
                return;
            }

            $error = $aliases->error($this->route('system'), $this->input('value'), $this->input('type'));

            if ($error) {
                $validator->errors()->add('value', $error);
            }

            if ($error = $aliases->darkError($this->input('value'), $this->input('dark_value'))) {
                $validator->errors()->add('dark_value', $error);
            }
        }];
    }

    public function messages(): array
    {
        return ['name.regex' => 'The name must be kebab-case, like primary-500.'];
    }
}
