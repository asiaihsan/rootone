<?php

namespace App\Http\Requests\Contrast;

use App\Enums\TokenType;
use Illuminate\Foundation\Http\FormRequest;

class CheckContrastRequest extends FormRequest
{
    public function rules(): array
    {
        $hex = 'regex:'.TokenType::Color->pattern();

        return [
            'foreground' => ['required', 'string', $hex],
            'background' => ['required', 'string', $hex],
        ];
    }

    public function messages(): array
    {
        return ['regex' => 'The :attribute must be a hex color like #FFF or #1E3A5F.'];
    }
}
