<?php

namespace App\Http\Requests\Contrast;

use App\Enums\TokenType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContrastPairRequest extends FormRequest
{
    public function rules(): array
    {
        // Must be a color token from this same system.
        $colorToken = Rule::exists('tokens', 'id')
            ->where('design_system_id', $this->route('system')->id)
            ->where('type', TokenType::Color->value);

        return [
            'foreground_token_id' => ['required', 'integer', $colorToken],
            'background_token_id' => [
                'required', 'integer', 'different:foreground_token_id', $colorToken,
                // The same pair can't be saved twice.
                Rule::unique('contrast_pairs')->where('foreground_token_id', $this->integer('foreground_token_id')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'exists' => 'The :attribute must be a color token in this system.',
            'background_token_id.unique' => 'This pair already exists.',
        ];
    }
}
