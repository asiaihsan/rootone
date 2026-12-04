<?php

namespace App\Http\Requests\Version;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'format' => ['nullable', Rule::in(['css', 'json'])],
            'version' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
