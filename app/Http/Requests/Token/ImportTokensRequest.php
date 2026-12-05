<?php

namespace App\Http\Requests\Token;

use App\Enums\TokenType;
use App\Rules\ValidTokenValue;
use App\Services\AliasResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'tokens.*.dark_value' => ['nullable', 'string', 'max:255', new ValidTokenValue], // checked like value
            'tokens.*.group' => ['nullable', 'string', 'max:100'],
            'tokens.*.description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Runs after the rules above. An alias may refer to a token that already exists,
    // or to one that comes earlier in the same list (they are saved in order).
    public function after(AliasResolver $aliases): array
    {
        return [function (Validator $validator) use ($aliases) {
            if ($validator->errors()->isNotEmpty()) {
                return; // the other mistakes are shown first
            }

            $earlier = []; // ["primary-500" => "color", ...]

            foreach ($this->input('tokens') as $i => $token) {
                $error = $aliases->error($this->route('system'), $token['value'], $token['type'], earlier: $earlier);

                if ($error) {
                    $validator->errors()->add("tokens.$i.value", $error);
                }

                if ($error = $aliases->darkError($token['value'], $token['dark_value'] ?? null)) {
                    $validator->errors()->add("tokens.$i.dark_value", $error);
                }

                $earlier[$token['name']] = $token['type'];
            }
        }];
    }

    public function messages(): array
    {
        return ['tokens.*.name.regex' => 'The name must be kebab-case, like primary-500.'];
    }
}
