<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Models\Token;
use App\Rules\ValidTokenValue;
use App\Services\AliasResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTokenRequest extends FormRequest
{
    // Fill in the current type and value if they were not sent. This way they are
    // always checked together: you can't turn "#FFF" into a spacing token.
    // An alias keeps its "{primary-500}", so changing only the description keeps it an alias.
    protected function prepareForValidation(): void
    {
        $token = $this->route('token');
        $value = $token->aliasOf ? '{'.$token->aliasOf->name.'}' : $token->value;
        $this->mergeIfMissing(['type' => $token->type->value, 'value' => $value]);

        // Keep the dark value too, but not when the token is (or becomes) an alias:
        // then the dark value comes from the token it refers to.
        $isAlias = Token::aliasName($this->input('value')) !== null;
        $this->mergeIfMissing(['dark_value' => $isAlias || $token->aliasOf ? null : $token->dark_value]);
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

            $error = $aliases->error($this->route('system'), $this->input('value'), $this->input('type'), $this->route('token'));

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
